<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PricingService
{
    private const CACHE_RATES_KEY = 'pricing_exchange_rates_v1';
    private const CACHE_SETTINGS_KEY = 'pricing_site_settings_v1';
    private const CACHE_CATEGORIES_KEY = 'pricing_categories_map_v1';

    private static ?array $ratesMemo = null;
    private static ?array $settingsMemo = null;
    private static ?array $categoriesMemo = null;

    /**
     * Clear both in-request memory and shared cache (call after category/settings/rate updates).
     */
    public static function clearCache(): void
    {
        self::$ratesMemo = null;
        self::$settingsMemo = null;
        self::$categoriesMemo = null;

        Cache::forget(self::CACHE_RATES_KEY);
        Cache::forget(self::CACHE_SETTINGS_KEY);
        Cache::forget(self::CACHE_CATEGORIES_KEY);
    }

    /**
     * Latest exchange rates (cached 30 min + per-request memo).
     */
    public static function getExchangeRates(): array
    {
        if (self::$ratesMemo !== null) {
            return self::$ratesMemo;
        }

        $rates = Cache::remember(self::CACHE_RATES_KEY, now()->addMinutes(30), function () {
            $curs = DB::table('curses')->latest('id')->first();
            return [
                'usd_sell' => $curs && (float) $curs->usd_sell > 0 ? (float) $curs->usd_sell : 0.0,
                'eur_sell' => $curs && (float) $curs->eur_sell > 0 ? (float) $curs->eur_sell : 0.0,
            ];
        });

        self::$ratesMemo = is_array($rates) ? $rates : ['usd_sell' => 0.0, 'eur_sell' => 0.0];
        return self::$ratesMemo;
    }

    /**
     * Default site markup settings (cached 30 min + per-request memo).
     */
    public static function getDefaultSettings(): array
    {
        if (self::$settingsMemo !== null) {
            return self::$settingsMemo;
        }

        $settings = Cache::remember(self::CACHE_SETTINGS_KEY, now()->addMinutes(30), function () {
            $row = DB::table('settings')->latest('id')->first();
            return [
                'price_procent' => $row !== null ? (float) $row->price_procent : 15.0,
            ];
        });

        self::$settingsMemo = is_array($settings) ? $settings : ['price_procent' => 15.0];
        return self::$settingsMemo;
    }

    /**
     * Category hierarchy map for fast recursive percent lookup: [id => [subcat, name, price_percent]].
     */
    public static function getCategoryMap(): array
    {
        if (self::$categoriesMemo !== null) {
            return self::$categoriesMemo;
        }

        $map = Cache::remember(self::CACHE_CATEGORIES_KEY, now()->addMinutes(30), function () {
            $hasCol = Schema::hasColumn('category', 'price_percent');
            $cols = $hasCol ? ['id', 'subcat', 'name', 'price_percent'] : ['id', 'subcat', 'name'];
            $rows = DB::table('category')->get($cols);
            $out = [];
            foreach ($rows as $row) {
                $out[(int) $row->id] = [
                    'id' => (int) $row->id,
                    'subcat' => (int) ($row->subcat ?? 0),
                    'name' => (string) ($row->name ?? ''),
                    'price_percent' => ($hasCol && $row->price_percent !== null && $row->price_percent !== '')
                        ? (float) $row->price_percent
                        : null,
                ];
            }
            return $out;
        });

        self::$categoriesMemo = is_array($map) ? $map : [];
        return self::$categoriesMemo;
    }

    /**
     * Walk recursively up the category tree (subcat -> parent id) to find the first non-null price_percent.
     *
     * @return array{percent:?float, inherited:bool, source_category_id:?int, source_category_name:?string}
     */
    public static function getEffectiveCategoryPercentInfo(?int $categoryId): array
    {
        $empty = [
            'percent' => null,
            'inherited' => false,
            'source_category_id' => null,
            'source_category_name' => null,
        ];

        if (!$categoryId || $categoryId <= 0) {
            return $empty;
        }

        $map = self::getCategoryMap();
        $currentId = (int) $categoryId;
        $visited = [];
        $depth = 0;

        while ($currentId > 0 && isset($map[$currentId]) && !isset($visited[$currentId]) && $depth < 25) {
            $visited[$currentId] = true;
            $cat = $map[$currentId];

            if ($cat['price_percent'] !== null) {
                return [
                    'percent' => (float) $cat['price_percent'],
                    'inherited' => $currentId !== (int) $categoryId,
                    'source_category_id' => $currentId,
                    'source_category_name' => $cat['name'],
                ];
            }

            $parentId = (int) ($cat['subcat'] ?? 0);
            if ($parentId <= 0 || $parentId === $currentId) {
                break;
            }
            $currentId = $parentId;
            $depth++;
        }

        return $empty;
    }

    public static function getEffectiveCategoryPercent(?int $categoryId): ?float
    {
        return self::getEffectiveCategoryPercentInfo($categoryId)['percent'];
    }

    /**
     * Resolve final display price for a Product (model, array, or stdClass).
     *
     * Priority:
     * 1. Effective category price_percent (own or inherited recursively from parent category):
     *    base_usd * usd_sell * (1 + percent / 100)
     * 2. B2B recommended online price (b2b_onlineprice, already in MDL)
     * 3. Legacy fallback (base_usd < 100 ? 20% : settings.price_procent)
     *
     * @param Product|array|object $product
     * @return array{price_mdl:?int, price_usd:?int, price_eur:?int, source:string, applied_percent:?float, source_category_name:?string}
     */
    public static function resolveProductPrice($product): array
    {
        if (is_numeric($product)) {
            return self::calculateFromUsd((float) $product, null);
        }

        $categoryId = (int) self::readField($product, 'category_id', 0);
        $baseUsd = self::extractBaseUsd($product);
        $onlineMdl = (float) self::readField($product, 'b2b_onlineprice', 0);

        $rates = self::getExchangeRates();
        $usdSell = (float) ($rates['usd_sell'] ?? 0);
        $eurSell = (float) ($rates['eur_sell'] ?? 0);

        $catInfo = self::getEffectiveCategoryPercentInfo($categoryId);

        // Rule 1: Category (or ancestor category) has an explicit percentage set
        if ($catInfo['percent'] !== null && $baseUsd > 0 && $usdSell > 0) {
            $markup = 1 + ($catInfo['percent'] / 100);
            $priceMdl = (int) ceil($baseUsd * $usdSell * $markup);

            return [
                'price_mdl' => $priceMdl,
                'price_usd' => (int) ceil($priceMdl / $usdSell),
                'price_eur' => $eurSell > 0 ? (int) ceil($priceMdl / $eurSell) : null,
                'source' => $catInfo['inherited'] ? 'category_percent_inherited' : 'category_percent',
                'applied_percent' => $catInfo['percent'],
                'source_category_name' => $catInfo['source_category_name'],
            ];
        }

        // Rule 2: No category percentage set -> use B2B recommended online price (MDL)
        if ($onlineMdl > 0) {
            $priceMdl = (int) ceil($onlineMdl);

            return [
                'price_mdl' => $priceMdl,
                'price_usd' => $usdSell > 0 ? (int) ceil($priceMdl / $usdSell) : null,
                'price_eur' => $eurSell > 0 ? (int) ceil($priceMdl / $eurSell) : null,
                'source' => 'onlineprice',
                'applied_percent' => null,
                'source_category_name' => null,
            ];
        }

        // Rule 3: Fallback for manual or older products without b2b_onlineprice
        return self::calculateFromUsd($baseUsd, $categoryId);
    }

    /**
     * Calculate price from a raw USD amount (legacy fallback or when only USD float is provided).
     */
    public static function calculateFromUsd(float $baseUsd, ?int $categoryId = null): array
    {
        $rates = self::getExchangeRates();
        $usdSell = (float) ($rates['usd_sell'] ?? 0);
        $eurSell = (float) ($rates['eur_sell'] ?? 0);

        if ($baseUsd <= 0 || $usdSell <= 0 || $eurSell <= 0) {
            return [
                'price_mdl' => null,
                'price_usd' => null,
                'price_eur' => null,
                'source' => 'none',
                'applied_percent' => null,
                'source_category_name' => null,
            ];
        }

        $catInfo = $categoryId ? self::getEffectiveCategoryPercentInfo($categoryId) : ['percent' => null, 'inherited' => false, 'source_category_name' => null];

        if ($catInfo['percent'] !== null) {
            $percent = (float) $catInfo['percent'];
            $source = $catInfo['inherited'] ? 'category_percent_inherited' : 'category_percent';
        } else {
            $settings = self::getDefaultSettings();
            $percent = $baseUsd < 100 ? 20.0 : (float) $settings['price_procent'];
            $source = 'fallback';
        }

        $markup = 1 + ($percent / 100);
        $priceMdl = (int) ceil($baseUsd * $usdSell * $markup);

        return [
            'price_mdl' => $priceMdl,
            'price_usd' => (int) ceil($priceMdl / $usdSell),
            'price_eur' => (int) ceil($priceMdl / $eurSell),
            'source' => $source,
            'applied_percent' => $percent,
            'source_category_name' => $catInfo['source_category_name'] ?? null,
        ];
    }

    /**
     * Extract base USD price for percentage calculation.
     */
    private static function extractBaseUsd($product): float
    {
        $price = (float) self::readField($product, 'price', 0);
        if ($price > 0) {
            return $price;
        }
        foreach (['b2b_dprice1', 'b2b_price', 'b2b_price1'] as $field) {
            $val = (float) self::readField($product, $field, 0);
            if ($val > 0) {
                return $val;
            }
        }
        return 0.0;
    }

    private static function readField($target, string $key, $default = null)
    {
        if (is_array($target)) {
            return $target[$key] ?? $default;
        }
        if (is_object($target)) {
            return $target->{$key} ?? $default;
        }
        return $default;
    }
}
