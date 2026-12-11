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

        $productIds = Product::whereIn('category_id', $categoryIds)->pluck('id')->all();
        if (empty($productIds)) {
            return [
                'price_min_mdl' => 0,
                'price_max_mdl' => 0,
                'groups' => [],
            ];
        }

        // Price range in MDL
        $minUsd = Product::whereIn('id', $productIds)->where('price', '>', 0)->min('price');
        $maxUsd = Product::whereIn('id', $productIds)->where('price', '>', 0)->max('price');
        $minCalc = $minUsd ? ProductsController::calculatePrice($minUsd) : ['price_mdl' => 0];
        $maxCalc = $maxUsd ? ProductsController::calculatePrice($maxUsd) : ['price_mdl' => 0];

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
            'price_min_mdl' => (int) ($minCalc['price_mdl'] ?? 0),
            'price_max_mdl' => (int) ($maxCalc['price_mdl'] ?? 0),
            'groups' => $groups,
        ];
    }

    /**
     * Apply request filters & sorting to a Product Eloquent query.
     */
    public function applyFilters($query, Request $request): array
    {
        $selectedAttrs = $request->input('f', []);
        if (!is_array($selectedAttrs)) {
            $selectedAttrs = [];
        }

        $inStock = $request->boolean('in_stock', false);
        if ($inStock) {
            $query->where('active', 1);
        }

        // Price filter (bounded 0..10,000,000 MDL -> convert to base USD for SQL)
        $priceMinMdl = $request->filled('price_min') ? min(10000000, max(0, (int) $request->input('price_min'))) : null;
        $priceMaxMdl = $request->filled('price_max') ? min(10000000, max(0, (int) $request->input('price_max'))) : null;

        if ($priceMinMdl !== null || $priceMaxMdl !== null) {
            $curs = DB::table('curses')->latest()->first();
            $siteSettings = DB::table('settings')->latest()->first();
            $usdRate = ($curs && (float) $curs->usd_sell > 0) ? (float) $curs->usd_sell : 18.0;
            $percent = ($siteSettings && (float) $siteSettings->price_procent > 0) ? (float) $siteSettings->price_procent : 15.0;
            $markup = 1 + ($percent / 100);

            if ($priceMinMdl !== null && $priceMinMdl > 0) {
                // Use 20% conservative upper markup so we don't accidentally exclude <$100 items
                $minUsd = $priceMinMdl / ($usdRate * max($markup, 1.20));
                $query->where('price', '>=', round($minUsd, 2));
            }
            if ($priceMaxMdl !== null && $priceMaxMdl > 0) {
                $maxUsd = $priceMaxMdl / ($usdRate * $markup);
                $query->where('price', '<=', round($maxUsd, 2));
            }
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
                $query->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;
            case 'newest':
                $query->orderByDesc('id');
                break;
            default:
                $sort = 'default';
                $query->orderByDesc('active')->orderBy('price', 'asc');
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
