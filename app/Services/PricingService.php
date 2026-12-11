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
     * Regular price priority:
     * 1. Effective category price_percent (own or inherited recursively from parent category):
     *    base_usd * usd_sell * (1 + percent / 100)
     * 2. B2B recommended online price (b2b_onlineprice, already in MDL)
     * 3. Legacy fallback (base_usd < 100 ? 20% : settings.price_procent)
     *
     * Promo overlay (when lower than regular price):
     * A. Manual admin special_price (MDL)
     * B. Automatic B2B b2b_promoprice (MDL)
     *
     * @param Product|array|object $product
     * @return array{
     *   price_mdl:?int,
     *   price_usd:?int,
     *   price_eur:?int,
     *   old_price_mdl:?int,
     *   is_promo:bool,
     *   discount_percent:?int,
     *   promo_source:?string,
     *   source:string,
     *   applied_percent:?float,
     *   source_category_name:?string
     * }
     */
    public static function resolveProductPrice($product): array
    {
        if (is_numeric($product)) {
            return self::calculateFromUsd((float) $product, null);
        }

        $categoryId = (int) self::readField($product, 'category_id', 0);
        $baseUsd = self::extractBaseUsd($product);
        $onlineMdl = (float) self::readField($product, 'b2b_onlineprice', 0);
        $manualSpecialRaw = self::readField($product, 'special_price', null);
        $manualSpecialMdl = (is_numeric($manualSpecialRaw) && (float) $manualSpecialRaw > 0)
            ? (int) ceil((float) $manualSpecialRaw)
            : 0;
        $b2bPromoRaw = self::readField($product, 'b2b_promoprice', null);
        $b2bPromoMdl = (is_numeric($b2bPromoRaw) && (float) $b2bPromoRaw > 0)
            ? (int) ceil((float) $b2bPromoRaw)
            : 0;

        $rates = self::getExchangeRates();
        $usdSell = (float) ($rates['usd_sell'] ?? 0);
        $eurSell = (float) ($rates['eur_sell'] ?? 0);

        $catInfo = self::getEffectiveCategoryPercentInfo($categoryId);

        $regularMdl = null;
        $source = 'none';
        $appliedPercent = null;
        $sourceCategoryName = null;

        // Rule 1: Category (or ancestor category) has an explicit percentage set
        if ($catInfo['percent'] !== null && $baseUsd > 0 && $usdSell > 0) {
            $markup = 1 + ($catInfo['percent'] / 100);
            $regularMdl = (int) ceil($baseUsd * $usdSell * $markup);
            $source = $catInfo['inherited'] ? 'category_percent_inherited' : 'category_percent';
            $appliedPercent = $catInfo['percent'];
            $sourceCategoryName = $catInfo['source_category_name'];
        } elseif ($onlineMdl > 0) {
            // Rule 2: No category percentage set -> use B2B recommended online price (MDL)
            $regularMdl = (int) ceil($onlineMdl);
            $source = 'onlineprice';
        } else {
            // Rule 3: Fallback for manual or older products without b2b_onlineprice
            $fallback = self::calculateFromUsd($baseUsd, $categoryId);
            $regularMdl = $fallback['price_mdl'];
            $source = $fallback['source'];
            $appliedPercent = $fallback['applied_percent'];
            $sourceCategoryName = $fallback['source_category_name'];
        }

        // Apply promo overlay (manual special_price takes precedence over automatic B2B promoprice)
        $finalMdl = $regularMdl;
        $oldPriceMdl = null;
        $isPromo = false;
        $discountPercent = null;
        $promoSource = null;

        if ($manualSpecialMdl > 0 && ($regularMdl === null || $manualSpecialMdl < $regularMdl)) {
            $finalMdl = $manualSpecialMdl;
            $oldPriceMdl = ($regularMdl !== null && $regularMdl > $manualSpecialMdl) ? $regularMdl : null;
            $isPromo = true;
            $promoSource = 'manual';
        } elseif ($b2bPromoMdl > 0 && $regularMdl !== null && $b2bPromoMdl < $regularMdl) {
            $finalMdl = $b2bPromoMdl;
            $oldPriceMdl = $regularMdl;
            $isPromo = true;
            $promoSource = 'b2b';
        }

        if ($isPromo && $oldPriceMdl !== null && $oldPriceMdl > 0 && $finalMdl !== null && $finalMdl < $oldPriceMdl) {
            $pct = (int) round((1 - ($finalMdl / $oldPriceMdl)) * 100);
            if ($pct >= 1) {
                $discountPercent = $pct;
            }
        }

        return [
            'price_mdl' => $finalMdl,
            'price_usd' => ($finalMdl !== null && $usdSell > 0) ? (int) ceil($finalMdl / $usdSell) : null,
            'price_eur' => ($finalMdl !== null && $eurSell > 0) ? (int) ceil($finalMdl / $eurSell) : null,
            'old_price_mdl' => $oldPriceMdl,
            'is_promo' => $isPromo,
            'discount_percent' => $discountPercent,
            'promo_source' => $promoSource,
            'source' => $source,
            'applied_percent' => $appliedPercent,
            'source_category_name' => $sourceCategoryName,
        ];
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
                'old_price_mdl' => null,
                'is_promo' => false,
                'discount_percent' => null,
                'promo_source' => null,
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
            'old_price_mdl' => null,
            'is_promo' => false,
            'discount_percent' => null,
            'promo_source' => null,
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
