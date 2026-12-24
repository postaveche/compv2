<?php

namespace App\Services;

use App\Models\Product;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class B2BAccentV2Service
{
    private const CACHE_GUID_KEY = 'b2b_v2_guid';
    private const CACHE_GUID_TIME_KEY = 'b2b_v2_guid_time';
    private const CACHE_FOLDERS_KEY = 'b2b_v2_folders';
    private const CACHE_STOCK_MAP_KEY = 'b2b_v2_stock_map';

    private string $baseUrl;
    private string $login;
    private string $password;
    private Client $http;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) env('B2B_ACCENT_URL', 'http://b2brestful.accent.md:8090'), '/');
        $this->login = (string) env('B2B_ACCENT_LOGIN', 'ITserviceGrup.APIuser');
        $this->password = (string) env('B2B_ACCENT_PASSWORD', '63EE5E47B8D62269EF78EB96A79F41EF');
        $this->http = new Client([
            'base_uri' => $this->baseUrl . '/',
            'timeout' => 30,
            'connect_timeout' => 10,
            'http_errors' => false,
        ]);
    }

    /**
     * Get cached GUID token (valid 9h on Accent API; cached 8h locally).
     */
    public function getGuid(bool $forceRefresh = false): string
    {
        if (!$forceRefresh) {
            $cached = Cache::get(self::CACHE_GUID_KEY);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        }

        $response = $this->http->post('loginuser/getid', [
            'json' => [
                'userlogin' => $this->login,
                'userpassword' => $this->password,
            ],
        ]);

        if ($response->getStatusCode() !== 200) {
            throw new \RuntimeException('Eroare autentificare B2B Accent (HTTP ' . $response->getStatusCode() . ').');
        }

        $data = json_decode((string) $response->getBody(), true);
        if (!is_array($data) || empty($data['guid'])) {
            throw new \RuntimeException('B2B Accent nu a returnat un token GUID valid.');
        }

        $guid = (string) $data['guid'];
        Cache::put(self::CACHE_GUID_KEY, $guid, now()->addHours(8));
        Cache::put(self::CACHE_GUID_TIME_KEY, now()->format('Y-m-d H:i:s'), now()->addHours(8));

        return $guid;
    }

    /**
     * Return connection/cache metadata for UI header.
     */
    public function getStatusInfo(): array
    {
        return [
            'guid_cached' => Cache::has(self::CACHE_GUID_KEY),
            'guid_obtained_at' => Cache::get(self::CACHE_GUID_TIME_KEY),
            'folders_cached' => Cache::has(self::CACHE_FOLDERS_KEY),
            'stock_cached' => Cache::has(self::CACHE_STOCK_MAP_KEY),
            'last_transaction_id' => (int) ($this->getSyncState('last_transaction_id') ?? Product::max('b2b_transaction_id') ?? 0),
            'last_sync_at' => $this->getSyncState('last_sync_at'),
            'last_sync_summary' => $this->getSyncState('last_sync_summary'),
        ];
    }

    /**
     * Clear all cached B2B V2 data.
     */
    public function clearCache(bool $includeGuid = false): void
    {
        Cache::forget(self::CACHE_FOLDERS_KEY);
        Cache::forget(self::CACHE_STOCK_MAP_KEY);
        if ($includeGuid) {
            Cache::forget(self::CACHE_GUID_KEY);
            Cache::forget(self::CACHE_GUID_TIME_KEY);
        }
    }

    /**
     * Execute an authenticated POST request with automatic single retry on expired GUID.
     */
    private function apiPost(string $pathTemplate, ?array $jsonBody = null, int $timeout = 30)
    {
        $attempts = 0;
        while ($attempts < 2) {
            $attempts++;
            $guid = $this->getGuid($attempts > 1);
            $path = str_replace('{guid}', $guid, ltrim($pathTemplate, '/'));

            $options = ['timeout' => $timeout];
            if ($jsonBody !== null) {
                $options['json'] = $jsonBody;
            }

            $response = $this->http->post($path, $options);
            $status = $response->getStatusCode();
            $body = (string) $response->getBody();

            if ($status === 200) {
                $trimmed = trim($body);
                if ($trimmed === '') {
                    // Accent API returns HTTP 200 with an empty body when the GUID was invalidated
                    // (e.g. another client/V1/production logged in and rotated the session token).
                    if ($attempts === 1) {
                        Cache::forget(self::CACHE_GUID_KEY);
                        continue;
                    }
                    return [];
                }
                $decoded = json_decode($trimmed, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $decoded;
                }
            }

            if ($attempts === 1 && in_array($status, [401, 403, 500], true)) {
                Cache::forget(self::CACHE_GUID_KEY);
                continue;
            }

            throw new \RuntimeException('Eroare API B2B (' . $path . '): HTTP ' . $status);
        }

        throw new \RuntimeException('Nu s-a putut comunica cu serverul B2B Accent.');
    }

    /**
     * Fetch all folders from B2B API (cached 30 min; never caches empty results).
     */
    public function getFolders(bool $forceRefresh = false): array
    {
        if (!$forceRefresh) {
            $cached = Cache::get(self::CACHE_FOLDERS_KEY);
            if (is_array($cached) && count($cached) > 0) {
                return $cached;
            }
        }

        $data = $this->apiPost('hard/{guid}/folders');
        $folders = is_array($data) ? $data : [];
        if (count($folders) > 0) {
            Cache::put(self::CACHE_FOLDERS_KEY, $folders, now()->addMinutes(30));
        }

        return $folders;
    }

    /**
     * Fetch products for a given B2B folder code, enriched with stock and local DB status.
     */
    public function getFolderProducts(int $folderCode, bool $includeStock = true): array
    {
        $items = $this->apiPost('hard/{guid}/filterbyparent/' . $folderCode);
        if (!is_array($items)) {
            return [];
        }

        // Filter out sub-folders if API returns any mixed items
        $products = array_values(array_filter($items, function ($item) {
            return empty($item['isfolder']);
        }));

        $codes = array_values(array_filter(array_map(fn ($p) => $p['code'] ?? null, $products)));
        $localMap = [];
        if (!empty($codes)) {
            $localMap = Product::whereIn('b2b_code', $codes)
                ->get(['id', 'b2b_code', 'price', 'active', 'category_id', 'sku', 'img_qty', 'b2b_transaction_id', 'product_info'])
                ->keyBy('b2b_code')
                ->all();
        }

        $stockMap = $includeStock ? $this->getStockMapSafe() : [];

        return array_map(function ($item) use ($localMap, $stockMap) {
            $code = (int) ($item['code'] ?? 0);
            $local = $localMap[$code] ?? null;
            $stock = $stockMap[$code] ?? null;

            $images = $this->parseImagesList($item['imagesList'] ?? null);

            return [
                'code' => $code,
                'parentcode' => $item['parentcode'] ?? null,
                'hardnum' => $item['hardnum'] ?? '',
                'hardname' => $item['hardname'] ?? '',
                'hardshortnameRom' => $item['hardshortnameRom'] ?? null,
                'hardshortnameRus' => $item['hardshortnameRus'] ?? null,
                'producername' => $item['producername'] ?? null,
                'warrantyname' => $item['warrantyname'] ?? null,
                'inpricelist' => (int) ($item['inpricelist'] ?? 0),
                'transaction_id' => (int) ($item['transaction_id'] ?? 0),
                'price1' => isset($item['price1']) ? (float) $item['price1'] : null,
                'dprice1' => isset($item['dprice1']) ? (float) $item['dprice1'] : null,
                'price' => $stock['price'] ?? (isset($item['lastprice']) ? (float) $item['lastprice'] : null),
                'onlineprice' => $stock['onlineprice'] ?? (isset($item['onlineprice']) ? (float) $item['onlineprice'] : null),
                'promoprice' => isset($item['promoprice']) ? (float) $item['promoprice'] : null,
                'promopricevalute' => $item['promopricevalute'] ?? 'MDL',
                'imagesList' => $item['imagesList'] ?? null,
                'images_count' => count($images),
                'qty' => $stock !== null ? (int) $stock['qty'] : null,
                'oqty' => $stock !== null ? (int) $stock['oqty'] : null,
                'local' => $local ? [
                    'id' => $local->id,
                    'price' => (float) $local->price,
                    'active' => (int) $local->active,
                    'category_id' => (int) $local->category_id,
                    'img_qty' => (int) $local->img_qty,
                    'has_specs' => !empty($local->product_info),
                    'transaction_id' => (int) ($local->b2b_transaction_id ?? 0),
                ] : null,
            ];
        }, $products);
    }

    /**
     * Search a product directly in B2B by articul (SKU) or B2B product ID.
     */
    public function searchProduct(string $query, string $type = 'articul'): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        if ($type === 'id') {
            $items = $this->apiPost('hard/{guid}/filterbyid', ['id' => (int) $query]);
        } else {
            $items = $this->apiPost('hard/{guid}/filterbyarticul', ['articul' => $query]);
        }

        if (!is_array($items)) {
            return [];
        }

        $results = [];
        foreach ($items as $item) {
            if (!empty($item['isfolder'])) {
                continue;
            }
            $code = (int) ($item['code'] ?? 0);
            $local = Product::where('b2b_code', $code)->first(['id', 'price', 'active', 'category_id', 'img_qty', 'product_info']);
            $stock = $this->getSingleProductStock($code);
            $images = $this->parseImagesList($item['imagesList'] ?? null);

            $results[] = [
                'code' => $code,
                'parentcode' => $item['parentcode'] ?? null,
                'hardnum' => $item['hardnum'] ?? '',
                'hardname' => $item['hardname'] ?? '',
                'hardshortnameRom' => $item['hardshortnameRom'] ?? null,
                'hardshortnameRus' => $item['hardshortnameRus'] ?? null,
                'producername' => $item['producername'] ?? null,
                'warrantyname' => $item['warrantyname'] ?? null,
                'inpricelist' => (int) ($item['inpricelist'] ?? 0),
                'transaction_id' => (int) ($item['transaction_id'] ?? 0),
                'price1' => isset($item['price1']) ? (float) $item['price1'] : null,
                'dprice1' => isset($item['dprice1']) ? (float) $item['dprice1'] : null,
                'onlineprice' => isset($item['onlineprice']) ? (float) $item['onlineprice'] : null,
                'imagesList' => $item['imagesList'] ?? null,
                'images_count' => count($images),
                'qty' => $stock['qty'] ?? null,
                'oqty' => $stock['oqty'] ?? null,
                'local' => $local ? [
                    'id' => $local->id,
                    'price' => (float) $local->price,
                    'active' => (int) $local->active,
                    'category_id' => (int) $local->category_id,
                    'img_qty' => (int) $local->img_qty,
                    'has_specs' => !empty($local->product_info),
                ] : null,
            ];
        }

        return $results;
    }

    /**
     * Get live stock for a single B2B product code.
     */
    public function getSingleProductStock(int $b2bCode): array
    {
        try {
            $data = $this->apiPost('stockstate/{guid}/productid/' . $b2bCode, null, 15);
            if (is_array($data) && isset($data[0])) {
                return [
                    'qty' => (int) ($data[0]['qty'] ?? 0),
                    'oqty' => (int) ($data[0]['oqty'] ?? 0),
                    'transaction_id' => (int) ($data[0]['transaction_id'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            Log::warning('B2B V2 stock fetch failed for ' . $b2bCode . ': ' . $e->getMessage());
        }

        return ['qty' => null, 'oqty' => null, 'transaction_id' => 0];
    }

    /**
     * Fetch product specifications (hardproperty) as JSON string compatible with frontend.
     */
    public function fetchProductPropertiesJson(int $b2bCode): ?string
    {
        try {
            $props = $this->apiPost('hardproperty/{guid}/productid/' . $b2bCode, null, 15);
            if (is_array($props) && count($props) > 0) {
                return json_encode($props, JSON_UNESCAPED_UNICODE);
            }
        } catch (\Throwable $e) {
            Log::warning('B2B V2 hardproperty failed for ' . $b2bCode . ': ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Build/cache a lightweight stock & price map from catalogandstock/0 (cached 10 min; never caches empty results).
     */
    public function getStockMapSafe(bool $forceRefresh = false): array
    {
        if (!$forceRefresh) {
            $cached = Cache::get(self::CACHE_STOCK_MAP_KEY);
            if (is_array($cached) && count($cached) > 0) {
                return $cached;
            }
        }

        try {
            $rows = $this->apiPost('hard/{guid}/catalogandstock/0', null, 45);
            if (!is_array($rows) || count($rows) === 0) {
                return [];
            }
            $map = [];
            foreach ($rows as $row) {
                if (!isset($row['code'])) {
                    continue;
                }
                $map[(int) $row['code']] = [
                    'qty' => (int) ($row['qty'] ?? 0),
                    'oqty' => (int) ($row['oqty'] ?? 0),
                    'price' => isset($row['price']) ? (float) $row['price'] : null,
                    'dprice1' => isset($row['dprice1']) ? (float) $row['dprice1'] : null,
                    'price1' => isset($row['price1']) ? (float) $row['price1'] : null,
                    'onlineprice' => isset($row['onlineprice']) ? (float) $row['onlineprice'] : null,
                    'promoprice' => isset($row['promoprice']) ? (float) $row['promoprice'] : null,
                    'promopricevalute' => isset($row['promopricevalute']) ? (string) $row['promopricevalute'] : null,
                ];
            }
            if (count($map) > 0) {
                Cache::put(self::CACHE_STOCK_MAP_KEY, $map, now()->addMinutes(10));
            }
            return $map;
        } catch (\Throwable $e) {
            Log::warning('B2B V2 catalogandstock map failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Import or update a batch of B2B product codes into a local category.
     */
    public function importProductsByCodes(array $codes, int $categoryId, array $options = []): array
    {
        $downloadImages = (bool) ($options['download_images'] ?? true);
        $forceImages = (bool) ($options['force_images'] ?? false);
        $fetchProperties = (bool) ($options['fetch_properties'] ?? true);
        $updateExisting = (bool) ($options['update_existing'] ?? true);
        $updateCategory = (bool) ($options['update_category'] ?? false);
        $priceField = in_array($options['price_field'] ?? 'dprice1', ['dprice1', 'price1', 'price'], true)
            ? $options['price_field']
            : 'dprice1';
        $activeMode = in_array($options['active_mode'] ?? 'stock_or_order', ['inpricelist', 'stock_only', 'stock_or_order'], true)
            ? $options['active_mode']
            : 'stock_or_order';

        $startedAt = microtime(true);
        $stockMap = $this->getStockMapSafe();
        $results = [];

        foreach ($codes as $rawCode) {
            $code = (int) $rawCode;
            if ($code <= 0) {
                continue;
            }

            try {
                $fetched = $this->apiPost('hard/{guid}/filterbyid', ['id' => $code], 20);
                $item = (is_array($fetched) && isset($fetched[0])) ? $fetched[0] : null;

                if (!$item) {
                    $results[] = [
                        'code' => $code,
                        'status' => 'error',
                        'message' => 'Produsul nu a fost găsit în B2B API.',
                    ];
                    continue;
                }

                $stock = $stockMap[$code] ?? $this->getSingleProductStock($code);
                $item['qty'] = $stock['qty'] ?? null;
                $item['oqty'] = $stock['oqty'] ?? null;
                foreach (['price', 'dprice1', 'price1', 'onlineprice', 'promoprice', 'promopricevalute'] as $pf) {
                    if (isset($stock[$pf]) && $stock[$pf] !== null && (!isset($item[$pf]) || $item[$pf] === null || $item[$pf] === '')) {
                        $item[$pf] = $stock[$pf];
                    }
                }

                $existing = Product::where('b2b_code', $code)->first();

                $price = $this->resolvePrice($item, $priceField);
                $active = $this->resolveActive($item, $activeMode);

                if ($existing) {
                    if (!$updateExisting) {
                        $results[] = [
                            'code' => $code,
                            'sku' => $item['hardnum'] ?? '',
                            'name' => $item['hardshortnameRom'] ?: ($item['hardname'] ?? ''),
                            'status' => 'skipped',
                            'local_id' => $existing->id,
                            'message' => 'Există deja (actualizare dezactivată).',
                        ];
                        continue;
                    }

                    $oldPrice = (float) $existing->price;
                    $oldActive = (int) $existing->active;

                    $existing->price = $price;
                    $existing->supplier = 'accent';
                    $this->applyB2bPrices($existing, $item, $stock);
                    $existing->active = $active;
                    $existing->b2b_transaction_id = (int) ($item['transaction_id'] ?? $existing->b2b_transaction_id);
                    if ($updateCategory) {
                        $existing->category_id = $categoryId;
                    }

                    $imagesInfo = '';
                    if ($downloadImages && ($forceImages || (int) $existing->img_qty === 0)) {
                        $dl = $this->downloadImages($item['imagesList'] ?? null, $forceImages);
                        if (!empty($dl['files'])) {
                            $existing->img = json_encode($dl['files']);
                            $existing->img_qty = count($dl['files']);
                            $imagesInfo = ', imagini: ' . count($dl['files']);
                        } elseif (!empty($dl['failed'])) {
                            $imagesInfo = ', FTP imagini eșuate: ' . count($dl['failed']);
                        }
                    }

                    $specsInfo = '';
                    if ($fetchProperties && empty($existing->product_info)) {
                        $propsJson = $this->fetchProductPropertiesJson($code);
                        if ($propsJson !== null) {
                            $existing->product_info = $propsJson;
                            $specsInfo = ', +caracteristici';
                        }
                    }

                    $existing->save();
                    if ($specsInfo !== '') {
                        ProductFilterService::indexProduct($existing);
                    }

                    $diffParts = [];
                    if (abs($oldPrice - $price) >= 0.01) {
                        $diffParts[] = 'preț: $' . number_format($oldPrice, 2) . ' → $' . number_format($price, 2);
                    } else {
                        $diffParts[] = 'preț: $' . number_format($price, 2) . ' (neschimbat)';
                    }
                    if ($oldActive !== $active) {
                        $diffParts[] = 'activ: ' . ($oldActive ? 'DA' : 'NU') . ' → ' . ($active ? 'DA' : 'NU');
                    } else {
                        $diffParts[] = 'activ: ' . ($active ? 'DA' : 'NU');
                    }

                    $results[] = [
                        'code' => $code,
                        'sku' => $existing->sku,
                        'name' => $existing->name_ro,
                        'status' => 'updated',
                        'local_id' => $existing->id,
                        'message' => 'Actualizat (' . implode(', ', $diffParts) . $imagesInfo . $specsInfo . ').',
                    ];
                } else {
                    $created = $this->createLocalProduct($item, $categoryId, $price, $active, $downloadImages, $forceImages, $fetchProperties);
                    $imgWarn = ($created['images_total'] > $created['images_ok'])
                        ? ' [FTP lipsă/eșuate: ' . ($created['images_total'] - $created['images_ok']) . ']'
                        : '';
                    $results[] = [
                        'code' => $code,
                        'sku' => $created['product']->sku,
                        'name' => $created['product']->name_ro,
                        'status' => 'created',
                        'local_id' => $created['product']->id,
                        'message' => 'Importat nou (preț: $' . number_format($price, 2) . ', activ: ' . ($active ? 'DA' : 'NU') . ', imagini: ' . $created['images_ok'] . '/' . $created['images_total'] . $imgWarn . ($created['specs_ok'] ? ', +caracteristici' : ', fără caracteristici') . ').',
                    ];
                }
            } catch (\Throwable $e) {
                Log::error('B2B V2 import error for code ' . $code . ': ' . $e->getMessage());
                $results[] = [
                    'code' => $code,
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ];
            }
        }

        // Record manual batch import in sync logs so user can inspect history & reasons
        $cntCreated = count(array_filter($results, fn ($r) => $r['status'] === 'created'));
        $cntUpdated = count(array_filter($results, fn ($r) => $r['status'] === 'updated'));
        $cntSkipped = count(array_filter($results, fn ($r) => $r['status'] === 'skipped'));
        $cntErrors = count(array_filter($results, fn ($r) => $r['status'] === 'error'));
        $this->recordSyncLog([
            'type' => 'manual_import',
            'trigger' => 'manual',
            'status' => $cntErrors > 0 ? 'error' : 'ok',
            'folders_processed' => 1,
            'created_count' => $cntCreated,
            'updated_count' => $cntUpdated,
            'skipped_count' => $cntSkipped,
            'error_count' => $cntErrors,
            'summary' => sprintf('Import manual (cat #%d): Noi: %d | Actualizate: %d | Sărite: %d | Erori: %d', $categoryId, $cntCreated, $cntUpdated, $cntSkipped, $cntErrors),
            'details' => [
                'items' => array_map(fn ($r) => [
                    'code' => $r['code'] ?? 0,
                    'sku' => $r['sku'] ?? '',
                    'name' => $r['name'] ?? ('#' . ($r['code'] ?? '')),
                    'local_id' => $r['local_id'] ?? null,
                    'status' => $r['status'],
                    'reason' => $r['message'] ?? '',
                ], $results),
            ],
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);

        return $results;
    }

    /**
     * Create a new Product row 100% compatible with existing comp.md schema & views.
     */
    private function createLocalProduct(
        array $item,
        int $categoryId,
        float $price,
        int $active,
        bool $downloadImages,
        bool $forceImages,
        bool $fetchProperties
    ): array {
        $fullname = trim((string) ($item['hardname'] ?? 'Produs B2B'));
        $nameRo = trim((string) ($item['hardshortnameRom'] ?? ''));
        if ($nameRo === '') {
            $nameRo = mb_strimwidth($fullname, 0, 120, '...');
        }
        $nameRu = trim((string) ($item['hardshortnameRus'] ?? ''));
        if ($nameRu === '') {
            $nameRu = mb_strimwidth($fullname, 0, 120, '...');
        }

        $shortName = mb_strimwidth($fullname, 0, 50, '...');
        $nameRo = mb_strimwidth($nameRo, 0, 240, '...');
        $nameRu = mb_strimwidth($nameRu, 0, 240, '...');

        $slugBase = Str::slug($nameRo);
        if ($slugBase === '') {
            $slugBase = 'produs-' . ($item['code'] ?? time());
        }
        $keywords = mb_strimwidth(str_replace('-', ',', $slugBase), 0, 480, '');

        $lastProduct = Product::orderByDesc('id')->first(['id']);
        $nextId = $lastProduct ? ($lastProduct->id + 1) : 1;
        $slug = mb_strimwidth($nextId . '-' . $slugBase, 0, 245, '');
        if (Product::where('slug', $slug)->exists()) {
            $slug = mb_strimwidth($nextId . '-' . ($item['code'] ?? rand(100, 999)) . '-' . $slugBase, 0, 245, '');
        }

        $downloadedFiles = [];
        $imagesTotal = count($this->parseImagesList($item['imagesList'] ?? null));
        if ($downloadImages && $imagesTotal > 0) {
            $dl = $this->downloadImages($item['imagesList'] ?? null, $forceImages);
            $downloadedFiles = $dl['files'];
        }

        $propsJson = $fetchProperties ? $this->fetchProductPropertiesJson((int) $item['code']) : null;

        $product = new Product();
        $product->name = $shortName;
        $product->name_ro = $nameRo;
        $product->name_ru = $nameRu;
        $product->description = mb_strimwidth($nameRo, 0, 480, '');
        $product->description_ru = mb_strimwidth($nameRu, 0, 480, '');
        $product->keywords = $keywords;
        $product->slug = $slug;
        $product->sku = mb_strimwidth((string) ($item['hardnum'] ?? $item['code']), 0, 48, '');
        $product->b2b_code = (int) $item['code'];
        $product->supplier = 'accent';
        $product->img = json_encode($downloadedFiles);
        $product->img_qty = count($downloadedFiles);
        $product->text = $fullname;
        $product->text_ru = $fullname;
        $product->price = $price;
        $this->applyB2bPrices($product, $item);
        $product->garantie = $this->parseWarranty($item['warrantyname'] ?? null);
        $product->product_info = $propsJson;
        $product->category_id = $categoryId;
        $product->b2b_parentcode = isset($item['parentcode']) ? (int) $item['parentcode'] : null;
        $product->user_id = Auth::id() ?? 1;
        $product->active = $active;
        $product->b2b_transaction_id = (int) ($item['transaction_id'] ?? 0);
        $product->save();
        if ($propsJson !== null) {
            ProductFilterService::indexProduct($product);
        }

        return [
            'product' => $product,
            'images_ok' => count($downloadedFiles),
            'images_total' => $imagesTotal,
            'specs_ok' => $propsJson !== null,
        ];
    }

    /**
     * Incremental (or full) sync of prices and stock for all existing B2B products in DB.
     */
    public function syncCatalogAndStock(array $options = []): array
    {
        $startedAt = microtime(true);
        $trigger = (string) ($options['trigger'] ?? 'manual');
        $settings = $this->getAutomationSettings();

        $fullSync = (bool) ($options['full_sync'] ?? false);
        $priceField = in_array($options['price_field'] ?? $settings['price_field'], ['dprice1', 'price1', 'price'], true)
            ? ($options['price_field'] ?? $settings['price_field'])
            : 'dprice1';
        $activeMode = in_array($options['active_mode'] ?? $settings['active_mode'], ['inpricelist', 'stock_only', 'stock_or_order'], true)
            ? ($options['active_mode'] ?? $settings['active_mode'])
            : 'stock_or_order';

        $lastTx = $fullSync
            ? 0
            : (int) ($this->getSyncState('last_transaction_id') ?? Product::max('b2b_transaction_id') ?? 0);

        $rows = $this->apiPost('hard/{guid}/catalogandstock/' . $lastTx, null, 60);
        if (!is_array($rows)) {
            $rows = [];
        }

        $localProducts = Product::whereNotNull('b2b_code')
            ->get([
                'id', 'b2b_code', 'supplier', 'sku', 'name_ro', 'price',
                'b2b_price', 'b2b_dprice1', 'b2b_price1', 'b2b_onlineprice', 'b2b_promoprice', 'b2b_promoprice_currency',
                'active', 'b2b_transaction_id',
            ])
            ->keyBy('b2b_code');

        $maxTx = $lastTx;
        $matched = 0;
        $updated = 0;
        $priceChanged = 0;
        $activated = 0;
        $deactivated = 0;
        $changes = [];
        $syncLogItems = [];
        $seenApiCodes = [];

        foreach ($rows as $row) {
            $tx = (int) ($row['transaction_id'] ?? 0);
            if ($tx > $maxTx) {
                $maxTx = $tx;
            }

            $code = (int) ($row['code'] ?? 0);
            if ($code > 0) {
                $seenApiCodes[$code] = true;
            }
            if ($code <= 0 || !$localProducts->has($code)) {
                continue;
            }

            $matched++;
            /** @var Product $product */
            $product = $localProducts->get($code);

            $newPrice = $this->resolvePrice($row, $priceField);
            $newActive = $this->resolveActive($row, $activeMode);

            $oldPrice = (float) $product->price;
            $oldOnline = (float) ($product->b2b_onlineprice ?? 0);
            $oldActive = (int) $product->active;

            $isPriceDiff = abs($oldPrice - $newPrice) >= 0.01;
            $isActiveDiff = $oldActive !== $newActive;
            $isTxDiff = $tx > (int) ($product->b2b_transaction_id ?? 0);
            $b2bPricesChanged = $this->applyB2bPrices($product, $row);
            $newOnline = (float) ($product->b2b_onlineprice ?? 0);
            $isOnlineDiff = abs($oldOnline - $newOnline) >= 0.01;

            $qtyVal = (int) ($row['qty'] ?? 0);
            $oqtyVal = (int) ($row['oqty'] ?? 0);

            if ($isPriceDiff || $isActiveDiff || $isTxDiff || $b2bPricesChanged) {
                $oldTx = (int) ($product->b2b_transaction_id ?? 0);
                $product->price = $newPrice;
                $product->supplier = 'accent';
                $product->active = $newActive;
                if ($tx > 0) {
                    $product->b2b_transaction_id = $tx;
                }
                $product->save();
                $updated++;

                if ($isPriceDiff || $isOnlineDiff) {
                    $priceChanged++;
                }
                if ($isActiveDiff) {
                    if ($newActive === 1) {
                        $activated++;
                    } else {
                        $deactivated++;
                    }
                }

                if (($isPriceDiff || $isOnlineDiff || $isActiveDiff) && count($changes) < 100) {
                    $changes[] = [
                        'local_id' => $product->id,
                        'b2b_code' => $code,
                        'sku' => $product->sku,
                        'name' => $product->name_ro,
                        'old_price' => $oldPrice,
                        'new_price' => $newPrice,
                        'old_online' => $oldOnline,
                        'new_online' => $newOnline,
                        'old_active' => $oldActive,
                        'new_active' => $newActive,
                        'qty' => $qtyVal,
                        'oqty' => $oqtyVal,
                    ];
                }

                if (count($syncLogItems) < 400) {
                    $parts = [];
                    if ($isPriceDiff) {
                        $parts[] = 'Preț USD: $' . number_format($oldPrice, 2) . ' → $' . number_format($newPrice, 2);
                    }
                    if ($isOnlineDiff) {
                        $parts[] = 'Online MDL: ' . number_format($oldOnline, 0) . ' → ' . number_format($newOnline, 0) . ' MDL';
                    }
                    if ($isActiveDiff) {
                        $parts[] = 'Activ: ' . ($oldActive ? 'DA' : 'NU') . ' → ' . ($newActive ? 'DA' : 'NU');
                    }
                    if (empty($parts)) {
                        $parts[] = $b2bPricesChanged
                            ? 'Prețuri B2B sincronizate'
                            : ('Modificare TX B2B (#' . $oldTx . ' → #' . $tx . ', preț $' . number_format($newPrice, 2) . ' și status ' . ($newActive ? 'Activ' : 'Inactiv') . ' neschimbate)');
                    }
                    $parts[] = 'Stoc B2B: qty=' . $qtyVal . ', oqty=' . $oqtyVal;

                    $syncLogItems[] = [
                        'code' => $code,
                        'sku' => $product->sku,
                        'name' => $product->name_ro,
                        'local_id' => $product->id,
                        'status' => 'updated',
                        'reason' => implode(' | ', $parts),
                    ];
                }
            } else {
                if (count($syncLogItems) < 400) {
                    $syncLogItems[] = [
                        'code' => $code,
                        'sku' => $product->sku,
                        'name' => $product->name_ro,
                        'local_id' => $product->id,
                        'status' => 'skipped',
                        'reason' => 'Fără modificări (preț $' . number_format($newPrice, 2) . ', activ ' . ($newActive ? 'DA' : 'NU') . ', stoc B2B: qty=' . $qtyVal . ', oqty=' . $oqtyVal . ').',
                    ];
                }
            }
        }

        // On FULL sync with a valid catalog (>= 100 rows), automatically deactivate local Accent B2B products
        // that have completely disappeared from Accent's catalogandstock/0 response.
        if ($fullSync && count($rows) >= 100) {
            foreach ($localProducts as $localCode => $product) {
                $codeInt = (int) $localCode;
                if ($codeInt <= 0 || isset($seenApiCodes[$codeInt])) {
                    continue;
                }
                if ((int) $product->active !== 1 || $product->effectiveSupplier() !== 'accent') {
                    continue;
                }

                $product->active = 0;
                $product->save();
                $updated++;
                $deactivated++;

                if (count($changes) < 100) {
                    $changes[] = [
                        'local_id' => $product->id,
                        'b2b_code' => $codeInt,
                        'sku' => $product->sku,
                        'name' => $product->name_ro,
                        'old_price' => (float) $product->price,
                        'new_price' => (float) $product->price,
                        'old_online' => (float) ($product->b2b_onlineprice ?? 0),
                        'new_online' => (float) ($product->b2b_onlineprice ?? 0),
                        'old_active' => 1,
                        'new_active' => 0,
                        'qty' => 0,
                        'oqty' => 0,
                    ];
                }

                if (count($syncLogItems) < 400) {
                    $syncLogItems[] = [
                        'code' => $codeInt,
                        'sku' => $product->sku,
                        'name' => $product->name_ro,
                        'local_id' => $product->id,
                        'status' => 'updated',
                        'reason' => 'Nu mai există în catalogul B2B Accent — dezactivat automat (Activ: DA → NU).',
                    ];
                }
            }
        }

        // Refresh stock cache if this was a full sync
        if ($fullSync && !empty($rows)) {
            $map = [];
            foreach ($rows as $row) {
                if (isset($row['code'])) {
                    $map[(int) $row['code']] = [
                        'qty' => (int) ($row['qty'] ?? 0),
                        'oqty' => (int) ($row['oqty'] ?? 0),
                        'price' => isset($row['price']) ? (float) $row['price'] : null,
                        'dprice1' => isset($row['dprice1']) ? (float) $row['dprice1'] : null,
                        'price1' => isset($row['price1']) ? (float) $row['price1'] : null,
                        'onlineprice' => isset($row['onlineprice']) ? (float) $row['onlineprice'] : null,
                        'promoprice' => isset($row['promoprice']) ? (float) $row['promoprice'] : null,
                        'promopricevalute' => isset($row['promopricevalute']) ? (string) $row['promopricevalute'] : null,
                    ];
                }
            }
            Cache::put(self::CACHE_STOCK_MAP_KEY, $map, now()->addMinutes(10));
        }

        $summaryText = sprintf(
            'API: %d | Locale găsite: %d | Actualizate: %d (Preț: %d, Activate: %d, Dezactivate: %d)',
            count($rows),
            $matched,
            $updated,
            $priceChanged,
            $activated,
            $deactivated
        );

        $this->setSyncState('last_transaction_id', (string) $maxTx);
        $this->setSyncState('last_sync_at', now()->format('Y-m-d H:i:s'));
        $this->setSyncState('last_sync_summary', $summaryText);

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
        $this->recordSyncLog([
            'type' => 'stock_sync',
            'trigger' => $trigger,
            'status' => 'ok',
            'folders_processed' => 0,
            'created_count' => 0,
            'updated_count' => $updated,
            'skipped_count' => max(0, $matched - $updated),
            'error_count' => 0,
            'summary' => ($fullSync ? '[FULL] ' : '[INC] ') . $summaryText,
            'details' => [
                'from_tx' => $lastTx,
                'new_tx' => $maxTx,
                'price_changed' => $priceChanged,
                'activated' => $activated,
                'deactivated' => $deactivated,
                'items' => $syncLogItems,
            ],
            'duration_ms' => $durationMs,
        ]);

        if ($trigger === 'cron' && !empty($settings['telegram_notify']) && ($priceChanged > 0 || $activated > 0 || $deactivated > 0)) {
            $this->notifyTelegram(
                "🔄 <b>B2B Sync Stoc/Preț</b>\n" .
                "Prețuri modificate: <b>{$priceChanged}</b>\n" .
                "Activate: <b>{$activated}</b> | Dezactivate: <b>{$deactivated}</b>\n" .
                "📅 " . now()->format('d.m.Y H:i')
            );
        }

        return [
            'from_transaction_id' => $lastTx,
            'new_transaction_id' => $maxTx,
            'api_rows' => count($rows),
            'local_matched' => $matched,
            'updated' => $updated,
            'price_changed' => $priceChanged,
            'activated' => $activated,
            'deactivated' => $deactivated,
            'summary' => $summaryText,
            'changes' => $changes,
        ];
    }

    /**
     * Automatically import new products (and update existing) ONLY from B2B folders
     * that have an associated local category in b2b_v2_folder_mappings.
     * Unmapped B2B categories are strictly ignored.
     */
    public function runAutoImportMappedFolders(string $trigger = 'cron', ?int $onlyFolderCode = null): array
    {
        $startedAt = microtime(true);
        $settings = $this->getAutomationSettings();

        $query = DB::table('b2b_v2_folder_mappings')
            ->where('category_id', '>', 0);

        if ($onlyFolderCode !== null) {
            $query->where('b2b_folder_code', $onlyFolderCode);
        } else {
            $query->where('auto_import', 1);
        }

        $mappings = $query->orderBy('b2b_folder_code')->get();

        $totalCreated = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;
        $totalErrors = 0;
        $folderReports = [];
        $logItems = [];
        $addLogItem = function (array $entry) use (&$logItems) {
            if (count($logItems) < 500) {
                $logItems[] = $entry;
            }
        };

        if ($mappings->isEmpty()) {
            $summary = 'Nu există categorii B2B asociate cu auto-import activat.';
            $this->recordSyncLog([
                'type' => 'auto_import',
                'trigger' => $trigger,
                'status' => 'ok',
                'folders_processed' => 0,
                'summary' => $summary,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
            return [
                'folders_processed' => 0,
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => 0,
                'summary' => $summary,
                'folders' => [],
            ];
        }

        // Refresh stock map once for the whole run
        $stockMap = $this->getStockMapSafe(true);
        $onlyAvailable = (bool) $settings['import_only_available'];
        $downloadImages = (bool) $settings['download_images'];
        $fetchProperties = (bool) $settings['fetch_properties'];
        $priceField = $settings['price_field'];
        $activeMode = $settings['active_mode'];

        foreach ($mappings as $map) {
            $folderCode = (int) $map->b2b_folder_code;
            $categoryId = (int) $map->category_id;
            $fCreated = 0;
            $fUpdated = 0;
            $fSkipped = 0;
            $fErrors = 0;

            try {
                $items = $this->apiPost('hard/{guid}/filterbyparent/' . $folderCode, null, 30);
                if (!is_array($items)) {
                    $items = [];
                }

                $products = array_values(array_filter($items, fn ($i) => empty($i['isfolder']) && !empty($i['code'])));
                $codes = array_map(fn ($p) => (int) $p['code'], $products);
                $existingMap = !empty($codes)
                    ? Product::whereIn('b2b_code', $codes)->get()->keyBy('b2b_code')
                    : collect();

                foreach ($products as $item) {
                    $code = (int) $item['code'];
                    $stock = $stockMap[$code] ?? null;
                    $item['qty'] = $stock['qty'] ?? null;
                    $item['oqty'] = $stock['oqty'] ?? null;
                    foreach (['price', 'dprice1', 'price1', 'onlineprice', 'promoprice', 'promopricevalute'] as $pf) {
                        if (isset($stock[$pf]) && $stock[$pf] !== null && (!isset($item[$pf]) || $item[$pf] === null || $item[$pf] === '')) {
                            $item[$pf] = $stock[$pf];
                        }
                    }

                    $price = $this->resolvePrice($item, $priceField);
                    $active = $this->resolveActive($item, $activeMode);

                    $prodTitle = trim((string) ($item['hardshortnameRom'] ?? '')) ?: trim((string) ($item['hardname'] ?? ('#' . $code)));
                    $prodSku = (string) ($item['hardnum'] ?? '');
                    $folderLabel = $map->b2b_folder_name ?: ('#' . $folderCode);

                    try {
                        if ($existingMap->has($code)) {
                            /** @var Product $existing */
                            $existing = $existingMap->get($code);
                            $tx = (int) ($item['transaction_id'] ?? 0);
                            $oldPrice = (float) $existing->price;
                            $oldActive = (int) $existing->active;
                            $isPriceDiff = abs($oldPrice - $price) >= 0.01;
                            $isActiveDiff = $oldActive !== $active;
                            $b2bPricesChanged = $this->applyB2bPrices($existing, $item, $stock);
                            $changed = $isPriceDiff || $isActiveDiff || $b2bPricesChanged || ($tx > (int) ($existing->b2b_transaction_id ?? 0));

                            if ($changed) {
                                $existing->price = $price;
                                $existing->supplier = 'accent';
                                $existing->active = $active;
                                if ($tx > 0) {
                                    $existing->b2b_transaction_id = $tx;
                                }
                                $existing->save();
                                $fUpdated++;

                                $parts = [];
                                if ($isPriceDiff) {
                                    $parts[] = 'Preț: $' . number_format($oldPrice, 2) . ' → $' . number_format($price, 2);
                                }
                                if ($isActiveDiff) {
                                    $parts[] = 'Activ: ' . ($oldActive ? 'DA' : 'NU') . ' → ' . ($active ? 'DA' : 'NU');
                                }
                                if (empty($parts)) {
                                    $parts[] = 'Actualizat TX #' . $tx . ' (preț/stoc neschimbate)';
                                }
                                $addLogItem([
                                    'code' => $code,
                                    'sku' => $prodSku,
                                    'name' => $prodTitle,
                                    'local_id' => $existing->id,
                                    'folder' => $folderLabel,
                                    'status' => 'updated',
                                    'reason' => implode(' | ', $parts),
                                ]);
                            } else {
                                $fSkipped++;
                                $addLogItem([
                                    'code' => $code,
                                    'sku' => $prodSku,
                                    'name' => $prodTitle,
                                    'local_id' => $existing->id,
                                    'folder' => $folderLabel,
                                    'status' => 'skipped',
                                    'reason' => 'Existent fără modificări (preț $' . number_format($price, 2) . ', activ ' . ($active ? 'DA' : 'NU') . ').',
                                ]);
                            }
                        } else {
                            // Skip new products that are out of stock if option is enabled
                            if ($onlyAvailable) {
                                $qtyVal = (int) ($item['qty'] ?? 0);
                                $oqtyVal = (int) ($item['oqty'] ?? 0);
                                $inPrice = (int) ($item['inpricelist'] ?? 0);
                                $isAvail = ($qtyVal > 0 || $oqtyVal > 0) && $inPrice === 1;
                                if (!$isAvail) {
                                    $fSkipped++;
                                    $why = $inPrice !== 1
                                        ? 'Nu este în pricelist (inpricelist=0)'
                                        : "Stoc 0 (qty={$qtyVal}, oqty={$oqtyVal}) — opțiunea «doar disponibile» e activă";
                                    $addLogItem([
                                        'code' => $code,
                                        'sku' => $prodSku,
                                        'name' => $prodTitle,
                                        'local_id' => null,
                                        'folder' => $folderLabel,
                                        'status' => 'skipped',
                                        'reason' => $why,
                                    ]);
                                    continue;
                                }
                            }

                            $created = $this->createLocalProduct(
                                $item,
                                $categoryId,
                                $price,
                                $active,
                                $downloadImages,
                                false,
                                $fetchProperties
                            );
                            $fCreated++;
                            $imgNote = 'imagini: ' . $created['images_ok'] . '/' . $created['images_total'];
                            if ($created['images_total'] > $created['images_ok']) {
                                $imgNote .= ' (FTP lipsă: ' . ($created['images_total'] - $created['images_ok']) . ')';
                            }
                            $addLogItem([
                                'code' => $code,
                                'sku' => $prodSku,
                                'name' => $prodTitle,
                                'local_id' => $created['product']->id,
                                'folder' => $folderLabel,
                                'status' => 'created',
                                'reason' => 'Importat nou (preț: $' . number_format($price, 2) . ', activ: ' . ($active ? 'DA' : 'NU') . ', ' . $imgNote . ($created['specs_ok'] ? ', +caracteristici' : '') . ').',
                            ]);
                        }
                    } catch (\Throwable $e) {
                        $fErrors++;
                        Log::error('B2B V2 auto-import product error (' . $code . '): ' . $e->getMessage());
                        $addLogItem([
                            'code' => $code,
                            'sku' => $prodSku,
                            'name' => $prodTitle,
                            'local_id' => null,
                            'folder' => $folderLabel,
                            'status' => 'error',
                            'reason' => 'Eroare: ' . $e->getMessage(),
                        ]);
                    }
                }

                DB::table('b2b_v2_folder_mappings')
                    ->where('id', $map->id)
                    ->update(['last_imported_at' => now(), 'updated_at' => now()]);
            } catch (\Throwable $e) {
                $fErrors++;
                Log::error('B2B V2 auto-import folder error (' . $folderCode . '): ' . $e->getMessage());
            }

            $totalCreated += $fCreated;
            $totalUpdated += $fUpdated;
            $totalSkipped += $fSkipped;
            $totalErrors += $fErrors;

            $folderReports[] = [
                'folder_code' => $folderCode,
                'folder_name' => $map->b2b_folder_name ?: ('#' . $folderCode),
                'category_id' => $categoryId,
                'created' => $fCreated,
                'updated' => $fUpdated,
                'skipped' => $fSkipped,
                'errors' => $fErrors,
            ];
        }

        $summary = sprintf(
            'Foldere mapate: %d | Produse noi: %d | Actualizate: %d | Sărite: %d | Erori: %d',
            $mappings->count(),
            $totalCreated,
            $totalUpdated,
            $totalSkipped,
            $totalErrors
        );

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
        $this->recordSyncLog([
            'type' => 'auto_import',
            'trigger' => $trigger,
            'status' => $totalErrors > 0 ? 'error' : 'ok',
            'folders_processed' => $mappings->count(),
            'created_count' => $totalCreated,
            'updated_count' => $totalUpdated,
            'skipped_count' => $totalSkipped,
            'error_count' => $totalErrors,
            'summary' => $summary,
            'details' => [
                'folders' => $folderReports,
                'items' => $logItems,
            ],
            'duration_ms' => $durationMs,
        ]);

        if ($trigger === 'cron' && !empty($settings['telegram_notify']) && ($totalCreated > 0 || $totalErrors > 0)) {
            $this->notifyTelegram(
                "📦 <b>B2B Auto-Import</b>\n" .
                "Foldere procesate: <b>{$mappings->count()}</b>\n" .
                "Produse noi importate: <b>{$totalCreated}</b>\n" .
                "Actualizate: <b>{$totalUpdated}</b> | Erori: <b>{$totalErrors}</b>\n" .
                "📅 " . now()->format('d.m.Y H:i')
            );
        }

        return [
            'folders_processed' => $mappings->count(),
            'created' => $totalCreated,
            'updated' => $totalUpdated,
            'skipped' => $totalSkipped,
            'errors' => $totalErrors,
            'summary' => $summary,
            'folders' => $folderReports,
            'duration_ms' => $durationMs,
        ];
    }

    public function getAutomationSettings(): array
    {
        $defaults = [
            'auto_sync_enabled' => true,
            'auto_import_enabled' => true,
            'price_field' => 'dprice1',
            'active_mode' => 'stock_or_order',
            'import_only_available' => true,
            'download_images' => true,
            'fetch_properties' => true,
            'telegram_notify' => true,
        ];

        $raw = $this->getSyncState('automation_settings');
        if (!$raw) {
            return $defaults;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return array_merge($defaults, $decoded);
    }

    public function saveAutomationSettings(array $input): array
    {
        $current = $this->getAutomationSettings();
        $clean = [
            'auto_sync_enabled' => (bool) ($input['auto_sync_enabled'] ?? $current['auto_sync_enabled']),
            'auto_import_enabled' => (bool) ($input['auto_import_enabled'] ?? $current['auto_import_enabled']),
            'price_field' => in_array($input['price_field'] ?? $current['price_field'], ['dprice1', 'price1', 'price'], true)
                ? ($input['price_field'] ?? $current['price_field'])
                : 'dprice1',
            'active_mode' => in_array($input['active_mode'] ?? $current['active_mode'], ['inpricelist', 'stock_only', 'stock_or_order'], true)
                ? ($input['active_mode'] ?? $current['active_mode'])
                : 'stock_or_order',
            'import_only_available' => (bool) ($input['import_only_available'] ?? $current['import_only_available']),
            'download_images' => (bool) ($input['download_images'] ?? $current['download_images']),
            'fetch_properties' => (bool) ($input['fetch_properties'] ?? $current['fetch_properties']),
            'telegram_notify' => (bool) ($input['telegram_notify'] ?? $current['telegram_notify']),
        ];

        $this->setSyncState('automation_settings', json_encode($clean));
        return $clean;
    }

    public function recordSyncLog(array $data): void
    {
        try {
            DB::table('b2b_v2_sync_logs')->insert([
                'type' => $data['type'] ?? 'stock_sync',
                'trigger' => $data['trigger'] ?? 'manual',
                'status' => $data['status'] ?? 'ok',
                'folders_processed' => (int) ($data['folders_processed'] ?? 0),
                'created_count' => (int) ($data['created_count'] ?? 0),
                'updated_count' => (int) ($data['updated_count'] ?? 0),
                'skipped_count' => (int) ($data['skipped_count'] ?? 0),
                'error_count' => (int) ($data['error_count'] ?? 0),
                'summary' => $data['summary'] ?? null,
                'details' => isset($data['details']) ? json_encode($data['details'], JSON_UNESCAPED_UNICODE) : null,
                'duration_ms' => (int) ($data['duration_ms'] ?? 0),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('B2B V2 recordSyncLog failed: ' . $e->getMessage());
        }
    }

    public function getRecentLogs(int $limit = 20): array
    {
        return DB::table('b2b_v2_sync_logs')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function ($row) {
                return [
                    'id' => (int) $row->id,
                    'type' => $row->type,
                    'trigger' => $row->trigger,
                    'status' => $row->status,
                    'folders_processed' => (int) $row->folders_processed,
                    'created_count' => (int) $row->created_count,
                    'updated_count' => (int) $row->updated_count,
                    'skipped_count' => (int) $row->skipped_count,
                    'error_count' => (int) $row->error_count,
                    'summary' => $row->summary,
                    'duration_ms' => (int) $row->duration_ms,
                    'created_at' => $row->created_at,
                ];
            })
            ->all();
    }

    public function getLogDetails(int $id): ?array
    {
        $row = DB::table('b2b_v2_sync_logs')->where('id', $id)->first();
        if (!$row) {
            return null;
        }
        $details = $row->details ? json_decode($row->details, true) : [];
        return [
            'id' => (int) $row->id,
            'type' => $row->type,
            'trigger' => $row->trigger,
            'status' => $row->status,
            'folders_processed' => (int) $row->folders_processed,
            'created_count' => (int) $row->created_count,
            'updated_count' => (int) $row->updated_count,
            'skipped_count' => (int) $row->skipped_count,
            'error_count' => (int) $row->error_count,
            'summary' => $row->summary,
            'details' => is_array($details) ? $details : [],
            'duration_ms' => (int) $row->duration_ms,
            'created_at' => $row->created_at,
        ];
    }

    public function clearLogs(): int
    {
        return DB::table('b2b_v2_sync_logs')->delete();
    }

    private function notifyTelegram(string $message): void
    {
        try {
            if (class_exists(\App\Services\TelegramService::class)) {
                \App\Services\TelegramService::send($message);
            }
        } catch (\Throwable $e) {
            Log::warning('B2B V2 Telegram notify failed: ' . $e->getMessage());
        }
    }

    /**
     * Download product images safely from Accent FTP server.
     */
    private function downloadImages(?string $imagesList, bool $forceRedownload = false): array
    {
        $names = $this->parseImagesList($imagesList);
        $saved = [];
        $failed = [];

        $ctx = stream_context_create([
            'ftp' => ['timeout' => 10],
            'http' => ['timeout' => 10],
        ]);

        foreach ($names as $filename) {
            $storagePath = 'public/products/' . $filename;
            if (!$forceRedownload && Storage::exists($storagePath)) {
                $saved[] = $filename;
                continue;
            }

            $ftpUrl = 'ftp://ftp.accent.md/aeimages/' . rawurlencode($filename);
            $binary = @file_get_contents($ftpUrl, false, $ctx);
            if (($binary === false || strlen($binary) <= 100) && function_exists('curl_init')) {
                $ch = curl_init($ftpUrl);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_TIMEOUT => 15,
                    CURLOPT_FTP_USE_EPSV => false,
                ]);
                $curlData = curl_exec($ch);
                curl_close($ch);
                if (is_string($curlData) && strlen($curlData) > 100) {
                    $binary = $curlData;
                }
            }
            if ($binary !== false && strlen($binary) > 100) {
                Storage::put($storagePath, $binary);
                $saved[] = $filename;
            } else {
                $failed[] = $filename;
            }
        }

        return ['files' => $saved, 'failed' => $failed];
    }

    private function parseImagesList(?string $imagesList): array
    {
        if ($imagesList === null || trim($imagesList) === '') {
            return [];
        }

        $parts = array_map('trim', explode(',', $imagesList));
        return array_values(array_filter($parts, fn ($f) => $f !== ''));
    }

    private function parseWarranty(?string $warranty): int
    {
        if ($warranty === null || trim($warranty) === '') {
            return 0;
        }
        if (stripos($warranty, 'lifetime') !== false) {
            return 36;
        }
        $digits = preg_replace('/[^0-9]/', '', $warranty);
        return $digits !== '' ? (int) $digits : 0;
    }

    private function resolvePrice(array $item, string $priceField): float
    {
        $val = $item[$priceField] ?? $item['dprice1'] ?? $item['price1'] ?? $item['price'] ?? 0;
        return round((float) $val, 2);
    }

    /**
     * Persist all B2B Accent price columns on a Product model.
     * Returns true if at least one B2B price column changed.
     */
    private function applyB2bPrices(Product $product, array $item, ?array $stock = null): bool
    {
        $changed = false;

        $numericMap = [
            'b2b_price' => $item['price'] ?? ($stock['price'] ?? null),
            'b2b_dprice1' => $item['dprice1'] ?? ($stock['dprice1'] ?? null),
            'b2b_price1' => $item['price1'] ?? ($stock['price1'] ?? null),
            'b2b_onlineprice' => $item['onlineprice'] ?? ($stock['onlineprice'] ?? null),
        ];

        foreach ($numericMap as $column => $rawVal) {
            if ($rawVal === null || $rawVal === '') {
                continue;
            }
            $newVal = round((float) $rawVal, 2);
            $oldVal = $product->{$column};
            if ($oldVal === null || abs((float) $oldVal - $newVal) >= 0.01) {
                $product->{$column} = $newVal;
                $changed = true;
            }
        }

        // Promo price: explicitly clear to null when B2B promo expires!
        $promoKeyPresent = array_key_exists('promoprice', $item) || ($stock !== null && array_key_exists('promoprice', $stock));
        if ($promoKeyPresent) {
            $rawPromo = array_key_exists('promoprice', $item) ? $item['promoprice'] : ($stock['promoprice'] ?? null);
            $newPromo = ($rawPromo !== null && $rawPromo !== '' && (float) $rawPromo > 0)
                ? round((float) $rawPromo, 2)
                : null;
            $oldPromo = $product->b2b_promoprice !== null ? (float) $product->b2b_promoprice : null;

            if ($newPromo === null && $oldPromo !== null) {
                $product->b2b_promoprice = null;
                $product->b2b_promoprice_currency = null;
                $changed = true;
            } elseif ($newPromo !== null && ($oldPromo === null || abs($oldPromo - $newPromo) >= 0.01)) {
                $product->b2b_promoprice = $newPromo;
                $changed = true;
            }
        }

        if ($product->b2b_promoprice !== null) {
            $promoCurrency = $item['promopricevalute'] ?? ($stock['promopricevalute'] ?? null);
            if ($promoCurrency !== null && trim((string) $promoCurrency) !== '') {
                $cleanCurr = mb_substr(trim((string) $promoCurrency), 0, 10);
                if ((string) ($product->b2b_promoprice_currency ?? '') !== $cleanCurr) {
                    $product->b2b_promoprice_currency = $cleanCurr;
                    $changed = true;
                }
            }
        }

        return $changed;
    }

    private function resolveActive(array $item, string $activeMode): int
    {
        $inPriceList = (int) ($item['inpricelist'] ?? 0);
        $qty = $item['qty'] ?? null;
        $oqty = $item['oqty'] ?? null;

        if ($activeMode === 'inpricelist' || ($qty === null && $oqty === null)) {
            return $inPriceList === 1 ? 1 : 0;
        }

        if ($activeMode === 'stock_only') {
            return ((int) $qty > 0 && $inPriceList === 1) ? 1 : 0;
        }

        // stock_or_order
        return (((int) $qty > 0 || (int) $oqty > 0) && $inPriceList === 1) ? 1 : 0;
    }

    public function getSyncState(string $key): ?string
    {
        $row = DB::table('b2b_v2_sync_state')->where('key', $key)->first();
        return $row ? $row->value : null;
    }

    public function setSyncState(string $key, ?string $value): void
    {
        DB::table('b2b_v2_sync_state')->updateOrInsert(
            ['key' => $key],
            ['value' => $value, 'updated_at' => now(), 'created_at' => now()]
        );
    }
}
