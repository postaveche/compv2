<?php

namespace App\Services;

use App\Http\Controllers\ProductsController;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductFilterService
{
    /**
     * Properties that are unique per product or noisy and should never become category filters.
     */
    private const EXCLUDED_KEYS = [
        'cod-producator',
        'model',
        'part-number',
        'seria',
        'greutate',
        'greutate-kg',
        'dimensiuni',
        'dimensiuni-mm',
        'garantie',
        'garantie-luni',
        'continut-pachet',
        'altele',
        'observatii',
    ];

    /**
     * Priority boost for the most useful e-commerce filter keys (lower = higher in sidebar).
     */
    private const PRIORITY_KEYS = [
        'producator' => 1,
        'tipul-dispozitivului' => 2,
        'domeniul-de-aplicare' => 3,
        'diagonala-ecranului-inch' => 4,
        'diagonala' => 4,
        'rezolutia-ecranului' => 5,
        'tip-procesor' => 6,
        'procesor' => 6,
        'capacitatea-memoriei-ram' => 7,
        'memorie-ram' => 7,
        'volumul-unitatii-de-stocare' => 8,
        'tipul-unitatii-de-stocare' => 9,
        'modelul-procesorului-grafic' => 10,
        'sistem-de-operare' => 11,
        'culoare' => 12,
    ];

    /**
     * Extract and index filterable attributes from a Product's product_info JSON.
     */
    public static function indexProduct(Product $product): int
    {
        if (!Schema::hasTable('product_attributes')) {
            return 0;
        }

        DB::table('product_attributes')->where('product_id', $product->id)->delete();

        if (empty($product->product_info)) {
            return 0;
        }

        $items = json_decode($product->product_info, true);
        if (!is_array($items) || empty($items)) {
            return 0;
        }

        $rows = [];
        $seen = [];

        foreach ($items as $item) {
            // Keep Accent webVisible=1 properties (or Producator/Tipul dispozitivului even if webVisible is null)
            $nameRo = trim((string) ($item['propertyNameRom'] ?? $item['propertyNameRus'] ?? ''));
            $nameRu = trim((string) ($item['propertyNameRus'] ?? $item['propertyNameRom'] ?? ''));
            $valRo = self::cleanValue((string) ($item['descriptionRom'] ?? $item['description'] ?? ''));
            $valRu = self::cleanValue((string) ($item['description'] ?? $item['descriptionRom'] ?? ''));

            if ($nameRo === '' || $valRo === '') {
                continue;
            }

            $attrKey = Str::slug($nameRo);
            if ($attrKey === '' || in_array($attrKey, self::EXCLUDED_KEYS, true)) {
                continue;
            }

            $webVisible = $item['webVisible'] ?? null;
            $alwaysInclude = in_array($attrKey, ['producator', 'tipul-dispozitivului', 'culoare'], true);
            if (!$alwaysInclude && (int) $webVisible !== 1) {
                continue;
            }

            // Skip overly long free-text descriptions (not good filter values)
            if (mb_strlen($valRo) > 70) {
                continue;
            }

            $valNorm = self::normalizeValue($valRo);
            if ($valNorm === '') {
                continue;
            }

            $dedupKey = $attrKey . '|' . $valNorm;
            if (isset($seen[$dedupKey])) {
                continue;
            }
            $seen[$dedupKey] = true;

            // Canonicalize brand casing (e.g. Dell / DELL -> DELL or clean Title)
            if ($attrKey === 'producator') {
                $valRo = mb_strtoupper($valRo);
                $valRu = mb_strtoupper($valRu);
            }

            $rows[] = [
                'product_id' => $product->id,
                'attr_key' => mb_substr($attrKey, 0, 100),
                'name_ro' => mb_substr($nameRo, 0, 160),
                'name_ru' => mb_substr($nameRu, 0, 160),
                'value_ro' => mb_substr($valRo, 0, 255),
                'value_ru' => mb_substr($valRu, 0, 255),
                'value_norm' => mb_substr($valNorm, 0, 160),
                'sort_order' => (int) ($item['sortOrder'] ?? 100),
            ];
        }

        if (!empty($rows)) {
            DB::table('product_attributes')->insert($rows);
        }

        return count($rows);
    }

    /**
     * Re-index all products that have product_info.
     */
    public static function reindexAll(): array
    {
        $productsCount = 0;
        $attrsCount = 0;

        Product::whereNotNull('product_info')
            ->select(['id', 'product_info'])
            ->chunkById(100, function ($chunk) use (&$productsCount, &$attrsCount) {
                foreach ($chunk as $product) {
                    $productsCount++;
                    $attrsCount += self::indexProduct($product);
                }
            });

        return [
            'products' => $productsCount,
            'attributes' => $attrsCount,
        ];
    }

    /**
     * Build available filter groups & price range for a set of category IDs.
     */
    public function getAvailableFilters(array $categoryIds, string $locale = 'ro'): array
    {
        if (empty($categoryIds) || !Schema::hasTable('product_attributes')) {
            return [
                'price_min_mdl' => 0,
                'price_max_mdl' => 0,
                'groups' => [],
            ];
        }

        $productsForPrice = Product::whereIn('category_id', $categoryIds)
            ->get(['id', 'category_id', 'price', 'special_price', 'b2b_price', 'b2b_dprice1', 'b2b_price1', 'b2b_onlineprice', 'b2b_promoprice']);
        if ($productsForPrice->isEmpty()) {
            return [
                'price_min_mdl' => 0,
                'price_max_mdl' => 0,
                'groups' => [],
            ];
        }

        $productIds = $productsForPrice->pluck('id')->all();

        // Price range in MDL (using exact PricingService rules: category % or b2b_onlineprice)
        $minMdl = null;
        $maxMdl = null;
        foreach ($productsForPrice as $p) {
            $res = PricingService::resolveProductPrice($p);
            $mdl = (int) ($res['price_mdl'] ?? 0);
            if ($mdl <= 0) {
                continue;
            }
            if ($minMdl === null || $mdl < $minMdl) {
                $minMdl = $mdl;
            }
            if ($maxMdl === null || $mdl > $maxMdl) {
                $maxMdl = $mdl;
            }
        }

        // Aggregate attributes for products in this category
        $raw = DB::table('product_attributes')
            ->whereIn('product_id', $productIds)
            ->select([
                'attr_key',
                DB::raw('MAX(name_ro) as name_ro'),
                DB::raw('MAX(name_ru) as name_ru'),
                'value_norm',
                DB::raw('MAX(value_ro) as value_ro'),
                DB::raw('MAX(value_ru) as value_ru'),
                DB::raw('MIN(sort_order) as min_sort'),
                DB::raw('COUNT(DISTINCT product_id) as prod_count'),
            ])
            ->groupBy('attr_key', 'value_norm')
            ->get();

        $grouped = [];
        foreach ($raw as $row) {
            $k = $row->attr_key;
            if (!isset($grouped[$k])) {
                $grouped[$k] = [
                    'key' => $k,
                    'label' => $locale === 'ru' ? ($row->name_ru ?: $row->name_ro) : $row->name_ro,
                    'priority' => self::PRIORITY_KEYS[$k] ?? (50 + (int) $row->min_sort),
                    'total_products' => 0,
                    'options' => [],
                ];
            }
            $grouped[$k]['total_products'] += (int) $row->prod_count;
            $grouped[$k]['options'][] = [
                'value' => $row->value_norm,
                'label' => $locale === 'ru' ? ($row->value_ru ?: $row->value_ro) : $row->value_ro,
                'count' => (int) $row->prod_count,
            ];
        }

        // Keep only useful filter groups (2..18 distinct values)
        $groups = [];
        foreach ($grouped as $g) {
            $optCount = count($g['options']);
            if ($optCount < 2 || $optCount > 18) {
                continue;
            }
            // Sort options: by count desc, then natural alphanumeric
            usort($g['options'], function ($a, $b) {
                if ($b['count'] !== $a['count']) {
                    return $b['count'] <=> $a['count'];
                }
                return strnatcasecmp($a['label'], $b['label']);
            });
            $groups[] = $g;
        }

        // Sort filter groups by priority then product coverage
        usort($groups, function ($a, $b) {
            if ($a['priority'] !== $b['priority']) {
                return $a['priority'] <=> $b['priority'];
            }
            return $b['total_products'] <=> $a['total_products'];
        });

        // Cap at top 10 most relevant filter groups for clean UX
        $groups = array_slice($groups, 0, 10);

        return [
            'price_min_mdl' => (int) ($minMdl ?? 0),
            'price_max_mdl' => (int) ($maxMdl ?? 0),
            'groups' => $groups,
        ];
    }

    /**
     * Apply request filters & sorting to a Product Eloquent query.
     */
    public function applyFilters($query, Request $request, array $categoryIds = []): array
    {
        $selectedAttrs = $request->input('f', []);
        if (!is_array($selectedAttrs)) {
            $selectedAttrs = [];
        }

        $inStock = $request->boolean('in_stock', false);
        if ($inStock) {
            $query->where('active', 1);
        }

        // Price filter (bounded 0..10,000,000 MDL -> uses exact effective MDL SQL expression)
        $priceMinMdl = $request->filled('price_min') ? min(10000000, max(0, (int) $request->input('price_min'))) : null;
        $priceMaxMdl = $request->filled('price_max') ? min(10000000, max(0, (int) $request->input('price_max'))) : null;

        $mdlExpr = $this->buildEffectiveMdlSql($categoryIds);

        if ($priceMinMdl !== null && $priceMinMdl > 0) {
            $query->whereRaw("({$mdlExpr}) >= ?", [$priceMinMdl]);
        }
        if ($priceMaxMdl !== null && $priceMaxMdl > 0) {
            $query->whereRaw("({$mdlExpr}) <= ?", [$priceMaxMdl]);
        }

        // Dynamic attribute filters (bounded to max 10 filter groups and 20 values each to prevent query abuse)
        $cleanSelected = [];
        if (Schema::hasTable('product_attributes')) {
            foreach (array_slice($selectedAttrs, 0, 10, true) as $attrKey => $values) {
                $safeKey = mb_substr(Str::slug((string) $attrKey), 0, 100);
                if ($safeKey === '') {
                    continue;
                }
                if (!is_array($values)) {
                    $values = [$values];
                }
                $normValues = array_slice(
                    array_values(array_filter(array_map(fn ($v) => mb_substr(trim((string) $v), 0, 160), $values))),
                    0,
                    20
                );
                if (empty($normValues)) {
                    continue;
                }
                $cleanSelected[$safeKey] = $normValues;

                $query->whereExists(function ($sub) use ($safeKey, $normValues) {
                    $sub->select(DB::raw(1))
                        ->from('product_attributes')
                        ->whereColumn('product_attributes.product_id', 'product.id')
                        ->where('product_attributes.attr_key', $safeKey)
                        ->whereIn('product_attributes.value_norm', $normValues);
                });
            }
        }

        // Sorting
        $sort = (string) $request->input('sort', 'default');
        switch ($sort) {
            case 'price_asc':
                $query->orderByRaw("({$mdlExpr}) ASC");
                break;
            case 'price_desc':
                $query->orderByRaw("({$mdlExpr}) DESC");
                break;
            case 'newest':
                $query->orderByDesc('id');
                break;
            default:
                $sort = 'default';
                $query->orderByDesc('active')->orderByRaw("({$mdlExpr}) ASC");
                break;
        }

        return [
            'in_stock' => $inStock,
            'price_min' => $priceMinMdl,
            'price_max' => $priceMaxMdl,
            'selected_attrs' => $cleanSelected,
            'sort' => $sort,
            'has_active' => $inStock || $priceMinMdl !== null || $priceMaxMdl !== null || !empty($cleanSelected),
        ];
    }

    /**
     * Build a safe SQL expression for the effective MDL price matching PricingService::resolveProductPrice().
     */
    private function buildEffectiveMdlSql(array $categoryIds): string
    {
        $rates = PricingService::getExchangeRates();
        $settings = PricingService::getDefaultSettings();
        $usdSell = (float) ($rates['usd_sell'] ?? 18.0);
        if ($usdSell <= 0) {
            $usdSell = 18.0;
        }
        $defaultMult = 1 + ((float) ($settings['price_procent'] ?? 15.0) / 100);
        $smallMult = 1.20;

        $usdStr = number_format($usdSell, 4, '.', '');
        $defStr = number_format($defaultMult, 4, '.', '');
        $smallStr = number_format($smallMult, 4, '.', '');

        $fallbackSql = "(CASE WHEN product.price < 100 THEN CEIL(product.price * {$usdStr} * {$smallStr}) ELSE CEIL(product.price * {$usdStr} * {$defStr}) END)";
        $hasOnlineCol = Schema::hasColumn('product', 'b2b_onlineprice');
        $defaultNoPercentSql = $hasOnlineCol
            ? "(CASE WHEN product.b2b_onlineprice IS NOT NULL AND product.b2b_onlineprice > 0 THEN CEIL(product.b2b_onlineprice) ELSE {$fallbackSql} END)"
            : $fallbackSql;

        $whenParts = [];
        foreach ($categoryIds as $cid) {
            $cidInt = (int) $cid;
            if ($cidInt <= 0) {
                continue;
            }
            $pct = PricingService::getEffectiveCategoryPercent($cidInt);
            if ($pct !== null) {
                $multStr = number_format(1 + ($pct / 100), 4, '.', '');
                $whenParts[] = "WHEN product.category_id = {$cidInt} THEN CEIL(product.price * {$usdStr} * {$multStr})";
            }
        }

        $regularSql = empty($whenParts)
            ? $defaultNoPercentSql
            : ('(CASE ' . implode(' ', $whenParts) . ' ELSE ' . $defaultNoPercentSql . ' END)');

        $hasPromoCol = Schema::hasColumn('product', 'b2b_promoprice');
        $promoBranch = $hasPromoCol
            ? " WHEN product.b2b_promoprice IS NOT NULL AND product.b2b_promoprice > 0 AND CEIL(product.b2b_promoprice) < {$regularSql} THEN CEIL(product.b2b_promoprice)"
            : '';

        return "(CASE"
            . " WHEN product.special_price IS NOT NULL AND product.special_price <> '' AND CAST(product.special_price AS DECIMAL(10,2)) > 0 AND CEIL(CAST(product.special_price AS DECIMAL(10,2))) < {$regularSql} THEN CEIL(CAST(product.special_price AS DECIMAL(10,2)))"
            . $promoBranch
            . " ELSE {$regularSql} END)";
    }

    private static function cleanValue(string $val): string
    {
        $val = str_replace(["\u{201D}", "\u{201C}", "\u{2033}", '″', '”', '“'], '"', $val);
        $val = preg_replace('/\s+/u', ' ', trim($val));
        return (string) $val;
    }

    private static function normalizeValue(string $val): string
    {
        $val = mb_strtolower(self::cleanValue($val));
        $val = preg_replace('/\s+/u', ' ', $val);
        return trim((string) $val);
    }
}
