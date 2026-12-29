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

class UltraB2BService
{
    private const CACHE_CATEGORIES_KEY = 'ultra_b2b_categories_v1';
    private const CACHE_AUTH_LOCK_KEY = 'ultra_b2b_auth_lock';
    private const RATE_LIMIT_HOURLY = 100;

    private string $baseUrl;
    private string $username;
    private string $password;
    private Client $http;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) env('ULTRA_B2B_URL', 'https://eshop.ultra.md/api'), '/');
        $this->username = trim((string) env('ULTRA_B2B_USERNAME', ''));
        $this->password = (string) env('ULTRA_B2B_PASSWORD', '');
        $this->http = new Client([
            'base_uri' => $this->baseUrl . '/',
            'timeout' => 30,
            'connect_timeout' => 10,
            'http_errors' => false,
            'verify' => true,
        ]);
    }

    public function isConfigured(): bool
    {
        return $this->username !== '' && $this->password !== '';
    }

    /**
     * Return connection, rate-limit and sync metadata for the AdminCP header.
     */
    public function getStatusInfo(): array
    {
        $tokenExp = (int) ($this->getSyncState('token_expires_at') ?? 0);
        $hourKey = 'ultra_b2b_req_count_' . date('YmdH');

        return [
            'configured' => $this->isConfigured(),
            'base_url' => $this->baseUrl,
            'username_masked' => $this->username !== '' ? $this->maskEmail($this->username) : null,
            'token_valid' => $tokenExp > time() + 60,
            'token_expires_at' => $tokenExp > 0 ? date('Y-m-d H:i:s', $tokenExp) : null,
            'categories_cached' => Cache::has(self::CACHE_CATEGORIES_KEY),
            'requests_this_hour' => (int) Cache::get($hourKey, 0),
            'rate_limit_hourly' => self::RATE_LIMIT_HOURLY,
            'last_changes_since' => $this->getSyncState('last_changes_since'),
            'last_sync_at' => $this->getSyncState('last_sync_at'),
            'last_sync_summary' => $this->getSyncState('last_sync_summary'),
            'ultra_products_count' => Product::whereNotNull('ultra_code')->count(),
            'ultra_products_active' => Product::whereNotNull('ultra_code')->where('active', 1)->count(),
        ];
    }

    public function clearCache(bool $includeTokens = false): void
    {
        Cache::forget(self::CACHE_CATEGORIES_KEY);
        if ($includeTokens) {
            $this->setSyncState('access_token', null);
            $this->setSyncState('refresh_token', null);
            $this->setSyncState('token_expires_at', null);
        }
    }

    /**
     * Obtain a valid Bearer access token (serialized with Cache::lock to avoid refresh_token collisions).
     */
    public function getAccessToken(bool $forceRefresh = false): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Credențialele Ultra B2B (ULTRA_B2B_USERNAME / ULTRA_B2B_PASSWORD) nu sunt configurate în .env.');
        }

        if (!$forceRefresh) {
            $token = $this->getSyncState('access_token');
            $exp = (int) ($this->getSyncState('token_expires_at') ?? 0);
            if (is_string($token) && $token !== '' && $exp > time() + 180) {
                return $token;
            }
        }

        return Cache::lock(self::CACHE_AUTH_LOCK_KEY, 15)->block(10, function () use ($forceRefresh) {
            // Re-check inside lock in case another worker just refreshed it
            if (!$forceRefresh) {
                $token = $this->getSyncState('access_token');
                $exp = (int) ($this->getSyncState('token_expires_at') ?? 0);
                if (is_string($token) && $token !== '' && $exp > time() + 180) {
                    return $token;
                }
            }

            // Try refresh token first if present and not expired
            $refreshToken = $this->getSyncState('refresh_token');
            $exp = (int) ($this->getSyncState('token_expires_at') ?? 0);
            if (is_string($refreshToken) && $refreshToken !== '' && $exp > time() + 15) {
                $refreshed = $this->requestRefreshToken($refreshToken);
                if ($refreshed !== null) {
                    return $refreshed;
                }
            }

            return $this->requestNewToken();
        });
    }

    private function requestRefreshToken(string $refreshToken): ?string
    {
        try {
            $response = $this->http->post('auth/refresh', [
                'headers' => ['Accept' => 'application/json'],
                'json' => ['refresh_token' => $refreshToken],
            ]);
            if ($response->getStatusCode() !== 200) {
                return null;
            }
            $data = json_decode((string) $response->getBody(), true);
            if (!is_array($data) || empty($data['access_token'])) {
                return null;
            }
            $this->storeTokenPair($data);
            return (string) $data['access_token'];
        } catch (\Throwable $e) {
            Log::warning('Ultra B2B refresh token failed, falling back to login: ' . $e->getMessage());
            return null;
        }
    }

    private function requestNewToken(): string
    {
        $response = $this->http->post('auth/token', [
            'headers' => ['Accept' => 'application/json'],
            'json' => [
                'username' => $this->username,
                'password' => $this->password,
            ],
        ]);

        $status = $response->getStatusCode();
        $body = (string) $response->getBody();

        if ($status === 429) {
            $retryAfter = $response->getHeaderLine('Retry-After') ?: 'câteva minute';
            throw new \RuntimeException("Limită Ultra API atinsă (429 Too Many Requests). Încearcă din nou peste {$retryAfter}s.");
        }
        if ($status !== 200) {
            throw new \RuntimeException("Eroare autentificare Ultra B2B (HTTP {$status}): " . mb_strimwidth($body, 0, 180, '...'));
        }

        $data = json_decode($body, true);
        if (!is_array($data) || empty($data['access_token'])) {
            throw new \RuntimeException('Ultra B2B nu a returnat un access_token valid.');
        }

        $this->storeTokenPair($data);
        return (string) $data['access_token'];
    }

    private function storeTokenPair(array $data): void
    {
        $expiresIn = max(300, (int) ($data['expires_in'] ?? 3600));
        $this->setSyncState('access_token', (string) $data['access_token']);
        if (!empty($data['refresh_token'])) {
            $this->setSyncState('refresh_token', (string) $data['refresh_token']);
        }
        $this->setSyncState('token_expires_at', (string) (time() + $expiresIn));
    }

    /**
     * Execute an authenticated Ultra B2B API request with automatic single retry on 401 and rate-limit tracking.
     */
    private function apiRequest(string $method, string $path, array $options = [], bool $allow404 = false)
    {
        $attempts = 0;
        while ($attempts < 2) {
            $attempts++;
            $token = $this->getAccessToken($attempts > 1);

            $reqOptions = array_merge([
                'timeout' => 30,
                'headers' => [],
            ], $options);

            $reqOptions['headers']['Accept'] = 'application/json';
            $reqOptions['headers']['Authorization'] = 'Bearer ' . $token;

            $this->incrementHourlyRequestCount();
            $response = $this->http->request($method, ltrim($path, '/'), $reqOptions);
            $status = $response->getStatusCode();
            $body = (string) $response->getBody();

            if ($status === 200) {
                $decoded = json_decode($body, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    return $decoded;
                }
                throw new \RuntimeException('Răspuns JSON invalid de la Ultra API (' . $path . ').');
            }

            if ($status === 404 && $allow404) {
                return null;
            }

            if ($status === 401 && $attempts === 1) {
                $this->setSyncState('access_token', null);
                $this->setSyncState('token_expires_at', null);
                continue;
            }

            if ($status === 429) {
                $retryAfter = $response->getHeaderLine('Retry-After') ?: '60';
                throw new \RuntimeException("Limită Ultra API atinsă (100 cereri/oră — HTTP 429). Așteaptă {$retryAfter} secunde.");
            }

            throw new \RuntimeException("Eroare Ultra API ({$method} /{$path}): HTTP {$status} " . mb_strimwidth($body, 0, 180, '...'));
        }

        throw new \RuntimeException('Nu s-a putut comunica cu serverul Ultra B2B.');
    }

    private function incrementHourlyRequestCount(): void
    {
        $key = 'ultra_b2b_req_count_' . date('YmdH');
        $current = (int) Cache::get($key, 0);
        Cache::put($key, $current + 1, now()->addMinutes(70));
    }

    public function testHealth(): array
    {
        $res = $this->apiRequest('GET', 'health', ['timeout' => 15]);
        return is_array($res) ? $res : ['status' => 'ok'];
    }

    /**
     * Fetch all active Ultra categories (cached 60 min to conserve the 100 req/h quota).
     */
    public function getCategories(bool $forceRefresh = false): array
    {
        if (!$forceRefresh) {
            $cached = Cache::get(self::CACHE_CATEGORIES_KEY);
            if (is_array($cached) && count($cached) > 0) {
                return $cached;
            }
        }

        $data = $this->apiRequest('GET', 'category', ['timeout' => 30]);
        $categories = is_array($data) ? $data : [];
        if (count($categories) > 0) {
            Cache::put(self::CACHE_CATEGORIES_KEY, $categories, now()->addMinutes(60));
        }

        return $categories;
    }

    /**
     * Fetch products for an Ultra category (code or uuid) using limit=1000 pagination, enriched with local DB match.
     */
    public function getCategoryProducts(string $categoryIdentifier, bool $inStockOnly = false): array
    {
        $allItems = [];
        $offset = 0;
        $limit = 1000;
        $pages = 0;

        while ($pages < 10) {
            $pages++;
            $query = [
                'category' => $categoryIdentifier,
                'limit' => $limit,
                'offset' => $offset,
            ];
            if ($inStockOnly) {
                $query['in_stock'] = 'true';
            }

            $batch = $this->apiRequest('GET', 'product', ['query' => $query, 'timeout' => 35]);
            if (!is_array($batch) || count($batch) === 0) {
                break;
            }

            foreach ($batch as $row) {
                $allItems[] = $row;
            }

            if (count($batch) < $limit) {
                break;
            }
            $offset += $limit;
        }

        return $this->enrichProductsWithLocalStatus($allItems);
    }

    /**
     * Look up a single Ultra product by ultra_code or ultra_uuid.
     */
    public function searchProduct(string $codeOrUuid): array
    {
        $q = trim($codeOrUuid);
        if ($q === '') {
            return [];
        }

        $item = $this->apiRequest('GET', 'product/' . rawurlencode($q), ['timeout' => 20], true);
        if (!is_array($item) || empty($item['ultra_code'])) {
            return [];
        }

        return $this->enrichProductsWithLocalStatus([$item]);
    }

    /**
     * Fetch up to 1000 products per request via POST /api/product/batch.
     */
    public function fetchProductsBatch(array $ultraCodes): array
    {
        $cleanCodes = array_values(array_unique(array_filter(array_map(fn ($c) => trim((string) $c), $ultraCodes))));
        if (empty($cleanCodes)) {
            return [];
        }

        $results = [];
        foreach (array_chunk($cleanCodes, 500) as $chunk) {
            $batch = $this->apiRequest('POST', 'product/batch', [
                'json' => ['ultra_codes' => $chunk],
                'timeout' => 45,
            ]);
            if (is_array($batch)) {
                foreach ($batch as $item) {
                    if (!empty($item['ultra_code'])) {
                        $results[(string) $item['ultra_code']] = $item;
                    }
                }
            }
        }

        return $results;
    }

    /**
     * Import or update a batch of Ultra product codes into a local category (uses /api/product/batch = 1 request!).
     */
    public function importProductsByCodes(array $codes, int $categoryId, array $options = []): array
    {
        $downloadImages = (bool) ($options['download_images'] ?? true);
        $forceImages = (bool) ($options['force_images'] ?? false);
        $updateExisting = (bool) ($options['update_existing'] ?? true);
        $updateCategory = (bool) ($options['update_category'] ?? false);

        $startedAt = microtime(true);
        $cleanCodes = array_values(array_unique(array_filter(array_map(fn ($c) => trim((string) $c), $codes))));
        $fetchedMap = $this->fetchProductsBatch($cleanCodes);

        $existingMap = !empty($cleanCodes)
            ? Product::whereIn('ultra_code', $cleanCodes)->get()->keyBy('ultra_code')
            : collect();

        $results = [];

        foreach ($cleanCodes as $code) {
            try {
                $item = $fetchedMap[$code] ?? null;
                if (!$item) {
                    $results[] = [
                        'code' => $code,
                        'status' => 'error',
                        'message' => 'Produsul nu este disponibil în Ultra API (omis din batch).',
                    ];
                    continue;
                }

                $names = $this->parseLocalizedName($item['product_name'] ?? '');
                $prices = $this->extractPrices($item);
                $qty = (int) ($item['quantity'] ?? 0);
                $active = $qty > 0 ? 1 : 0;
                $sku = trim((string) ($item['article_code'] ?? $code));

                /** @var Product|null $existing */
                $existing = $existingMap->get($code);

                if ($existing) {
                    if (!$updateExisting) {
                        $results[] = [
                            'code' => $code,
                            'sku' => $sku,
                            'name' => $names['ro'],
                            'status' => 'skipped',
                            'local_id' => $existing->id,
                            'message' => 'Există deja (actualizare dezactivată).',
                        ];
                        continue;
                    }

                    $oldPrice = (float) $existing->price;
                    $oldActive = (int) $existing->active;

                    $this->applyPricesToProduct($existing, $prices);
                    $existing->supplier = 'ultra';
                    if (!empty($item['url'])) {
                        $existing->supplier_url = mb_substr((string) $item['url'], 0, 500);
                    }
                    if (!empty($item['ultra_uuid'])) {
                        $existing->ultra_uuid = (string) $item['ultra_uuid'];
                    }
                    $existing->active = $active;
                    if ($updateCategory) {
                        $existing->category_id = $categoryId;
                    }

                    $imagesInfo = '';
                    $imgUrls = is_array($item['image_urls'] ?? null) ? $item['image_urls'] : [];
                    if ($downloadImages && !empty($imgUrls) && ($forceImages || (int) $existing->img_qty === 0)) {
                        $dl = $this->downloadImages($imgUrls, $code, $forceImages);
                        if (!empty($dl['files'])) {
                            $existing->img = json_encode($dl['files']);
                            $existing->img_qty = count($dl['files']);
                            $imagesInfo = ', imagini: ' . count($dl['files']);
                        }
                    }

                    $specsInfo = '';
                    if (empty($existing->product_info) && !empty($item['property_groups'])) {
                        $propsJson = $this->convertPropertyGroupsToJson($item['property_groups']);
                        if ($propsJson !== null) {
                            $existing->product_info = $propsJson;
                            $specsInfo = ', +caracteristici';
                        }
                    }

                    $existing->save();
                    if ($specsInfo !== '') {
                        ProductFilterService::indexProduct($existing);
                    }

                    $parts = [];
                    if (abs($oldPrice - (float) $existing->price) >= 0.01) {
                        $parts[] = 'USD: $' . number_format($oldPrice, 2) . ' → $' . number_format((float) $existing->price, 2);
                    }
                    if ($prices['online_mdl'] !== null) {
                        $parts[] = 'Online: ' . number_format($prices['online_mdl'], 0) . ' MDL';
                    }
                    if ($oldActive !== $active) {
                        $parts[] = 'Activ: ' . ($oldActive ? 'DA' : 'NU') . ' → ' . ($active ? 'DA' : 'NU');
                    } else {
                        $parts[] = 'Stoc: ' . $qty;
                    }

                    $results[] = [
                        'code' => $code,
                        'sku' => $existing->sku,
                        'name' => $existing->name_ro,
                        'status' => 'updated',
                        'local_id' => $existing->id,
                        'message' => 'Actualizat (' . implode(', ', $parts) . $imagesInfo . $specsInfo . ').',
                    ];
                } else {
                    $created = $this->createLocalProduct($item, $categoryId, $prices, $active, $downloadImages, $forceImages);
                    $results[] = [
                        'code' => $code,
                        'sku' => $created['product']->sku,
                        'name' => $created['product']->name_ro,
                        'status' => 'created',
                        'local_id' => $created['product']->id,
                        'message' => 'Importat nou (Online: ' . ($prices['online_mdl'] ? number_format($prices['online_mdl'], 0) . ' MDL' : '$' . number_format($prices['base_usd'], 2)) . ', stoc: ' . $qty . ', imagini: ' . $created['images_ok'] . '/' . $created['images_total'] . ($created['specs_ok'] ? ', +caracteristici' : '') . ').',
                    ];
                }
            } catch (\Throwable $e) {
                Log::error('Ultra B2B import error for ' . $code . ': ' . $e->getMessage());
                $results[] = [
                    'code' => $code,
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ];
            }
        }

        $cntCreated = count(array_filter($results, fn ($r) => $r['status'] === 'created'));
        $cntUpdated = count(array_filter($results, fn ($r) => $r['status'] === 'updated'));
        $cntSkipped = count(array_filter($results, fn ($r) => $r['status'] === 'skipped'));
        $cntErrors = count(array_filter($results, fn ($r) => $r['status'] === 'error'));

        $this->recordSyncLog([
            'type' => 'manual_import',
            'trigger' => 'manual',
            'status' => $cntErrors > 0 ? 'error' : 'ok',
            'categories_processed' => 1,
            'created_count' => $cntCreated,
            'updated_count' => $cntUpdated,
            'skipped_count' => $cntSkipped,
            'error_count' => $cntErrors,
            'summary' => sprintf('Import manual Ultra (cat #%d): Noi: %d | Actualizate: %d | Sărite: %d | Erori: %d', $categoryId, $cntCreated, $cntUpdated, $cntSkipped, $cntErrors),
            'details' => [
                'items' => array_map(fn ($r) => [
                    'code' => $r['code'] ?? '',
                    'sku' => $r['sku'] ?? '',
                    'name' => $r['name'] ?? ($r['code'] ?? ''),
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
     * Synchronize stock & prices for all local Ultra products.
     * - Incremental (default): reads /api/changes since last checkpoint, then batch-fetches changed local products.
     * - Full (--full): batch-fetches ALL local Ultra products in chunks of 500 and deactivates any omitted/unavailable ones.
     */
    public function syncCatalogAndStock(array $options = []): array
    {
        $startedAt = microtime(true);
        $trigger = (string) ($options['trigger'] ?? 'manual');
        $fullSync = (bool) ($options['full_sync'] ?? false);
        $settings = $this->getAutomationSettings();

        $localProducts = Product::whereNotNull('ultra_code')
            ->where('ultra_code', '!=', '')
            ->get([
                'id', 'ultra_code', 'ultra_uuid', 'supplier', 'sku', 'name_ro', 'price',
                'b2b_price', 'b2b_dprice1', 'b2b_price1', 'b2b_onlineprice', 'b2b_promoprice', 'b2b_promoprice_currency',
                'active', 'supplier_url',
            ])
            ->keyBy('ultra_code');

        if ($localProducts->isEmpty()) {
            $summary = 'Nu există produse Ultra importate local încă.';
            $this->recordSyncLog([
                'type' => 'stock_sync',
                'trigger' => $trigger,
                'status' => 'ok',
                'summary' => $summary,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
            return ['updated' => 0, 'price_changed' => 0, 'activated' => 0, 'deactivated' => 0, 'summary' => $summary];
        }

        $codesToCheck = [];
        $nextSince = null;
        $changesApiCount = 0;

        if ($fullSync) {
            $codesToCheck = $localProducts->keys()->map(fn ($k) => (string) $k)->all();
        } else {
            $since = $this->getSyncState('last_changes_since');
            if (!$since) {
                // First incremental run: check last 24h
                $since = gmdate('Y-m-d\TH:i:s\Z', time() - 86400);
            }

            $cursor = null;
            $pages = 0;
            $changedSet = [];

            while ($pages < 15) {
                $pages++;
                $query = ['since' => $since, 'limit' => 1000];
                if ($cursor !== null) {
                    $query['cursor'] = $cursor;
                }

                $resp = $this->apiRequest('GET', 'changes', ['query' => $query, 'timeout' => 30]);
                if (!is_array($resp)) {
                    break;
                }

                $changes = $resp['changes'] ?? [];
                $changesApiCount += count($changes);

                foreach ($changes as $ch) {
                    $ent = (string) ($ch['entity'] ?? '');
                    $eid = trim((string) ($ch['entity_id'] ?? ''));
                    if (in_array($ent, ['product', 'price', 'quantity'], true) && $eid !== '' && $localProducts->has($eid)) {
                        $changedSet[$eid] = true;
                    }
                }

                if (!empty($resp['next_since']) && count($changes) > 0) {
                    $nextSince = (string) $resp['next_since'];
                }

                $hasMore = !empty($resp['has_more']);
                $nextCursor = $resp['next_cursor'] ?? null;
                if (!$hasMore || !$nextCursor) {
                    break;
                }
                $cursor = (string) $nextCursor;
            }

            $codesToCheck = array_keys($changedSet);
        }

        $fetchedMap = !empty($codesToCheck) ? $this->fetchProductsBatch($codesToCheck) : [];

        $updated = 0;
        $priceChanged = 0;
        $activated = 0;
        $deactivated = 0;
        $syncLogItems = [];

        foreach ($codesToCheck as $code) {
            /** @var Product $product */
            $product = $localProducts->get($code);
            if (!$product) {
                continue;
            }

            $item = $fetchedMap[$code] ?? null;

            // Omitted from /api/product/batch => unavailable in Ultra API => deactivate automatically
            if ($item === null) {
                if ((int) $product->active === 1) {
                    $product->active = 0;
                    $product->save();
                    $updated++;
                    $deactivated++;
                    if (count($syncLogItems) < 400) {
                        $syncLogItems[] = [
                            'code' => $code,
                            'sku' => $product->sku,
                            'name' => $product->name_ro,
                            'local_id' => $product->id,
                            'status' => 'updated',
                            'reason' => 'Indisponibil / eliminat din Ultra API — dezactivat automat (Activ: DA → NU).',
                        ];
                    }
                }
                continue;
            }

            $prices = $this->extractPrices($item);
            $qty = (int) ($item['quantity'] ?? 0);
            $newActive = $qty > 0 ? 1 : 0;

            $oldPrice = (float) $product->price;
            $oldOnline = (float) ($product->b2b_onlineprice ?? 0);
            $oldActive = (int) $product->active;

            $pricesChanged = $this->applyPricesToProduct($product, $prices);
            $isActiveDiff = $oldActive !== $newActive;
            $isPriceDiff = abs($oldPrice - (float) $product->price) >= 0.01;
            $isOnlineDiff = abs($oldOnline - (float) ($product->b2b_onlineprice ?? 0)) >= 0.01;

            if ($pricesChanged || $isActiveDiff) {
                $product->active = $newActive;
                $product->supplier = 'ultra';
                if (!empty($item['url']) && empty($product->supplier_url)) {
                    $product->supplier_url = mb_substr((string) $item['url'], 0, 500);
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

                if (count($syncLogItems) < 400) {
                    $parts = [];
                    if ($isOnlineDiff) {
                        $parts[] = 'Online: ' . number_format($oldOnline, 0) . ' → ' . number_format((float) $product->b2b_onlineprice, 0) . ' MDL';
                    }
                    if ($isPriceDiff) {
                        $parts[] = 'USD: $' . number_format($oldPrice, 2) . ' → $' . number_format((float) $product->price, 2);
                    }
                    if ($isActiveDiff) {
                        $parts[] = 'Activ: ' . ($oldActive ? 'DA' : 'NU') . ' → ' . ($newActive ? 'DA' : 'NU');
                    }
                    $parts[] = 'Stoc Ultra: ' . $qty;

                    $syncLogItems[] = [
                        'code' => $code,
                        'sku' => $product->sku,
                        'name' => $product->name_ro,
                        'local_id' => $product->id,
                        'status' => 'updated',
                        'reason' => implode(' | ', $parts),
                    ];
                }
            }
        }

        if ($nextSince !== null) {
            $this->setSyncState('last_changes_since', $nextSince);
        } elseif ($fullSync) {
            $this->setSyncState('last_changes_since', gmdate('Y-m-d\TH:i:s\Z'));
        }

        $summaryText = sprintf(
            '%s Verificate: %d | Actualizate: %d (Preț: %d, Activate: %d, Dezactivate: %d)%s',
            $fullSync ? '[FULL]' : '[INC]',
            count($codesToCheck),
            $updated,
            $priceChanged,
            $activated,
            $deactivated,
            $fullSync ? '' : " | Evenimente API: {$changesApiCount}"
        );

        $this->setSyncState('last_sync_at', now()->format('Y-m-d H:i:s'));
        $this->setSyncState('last_sync_summary', $summaryText);

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
        $this->recordSyncLog([
            'type' => 'stock_sync',
            'trigger' => $trigger,
            'status' => 'ok',
            'categories_processed' => 0,
            'created_count' => 0,
            'updated_count' => $updated,
            'skipped_count' => max(0, count($codesToCheck) - $updated),
            'error_count' => 0,
            'summary' => $summaryText,
            'details' => [
                'full_sync' => $fullSync,
                'checked' => count($codesToCheck),
                'price_changed' => $priceChanged,
                'activated' => $activated,
                'deactivated' => $deactivated,
                'items' => $syncLogItems,
            ],
            'duration_ms' => $durationMs,
        ]);

        if ($trigger === 'cron' && !empty($settings['telegram_notify']) && ($priceChanged > 0 || $activated > 0 || $deactivated > 0)) {
            $this->notifyTelegram(
                "🔄 <b>Ultra B2B Sync Stoc/Preț</b>\n" .
                "Prețuri modificate: <b>{$priceChanged}</b>\n" .
                "Activate: <b>{$activated}</b> | Dezactivate: <b>{$deactivated}</b>\n" .
                "📅 " . now()->format('d.m.Y H:i')
            );
        }

        return [
            'checked' => count($codesToCheck),
            'updated' => $updated,
            'price_changed' => $priceChanged,
            'activated' => $activated,
            'deactivated' => $deactivated,
            'summary' => $summaryText,
        ];
    }

    /**
     * Automatically import new products (and update existing) ONLY from mapped Ultra categories.
     */
    public function runAutoImportMappedCategories(string $trigger = 'cron', ?string $onlyCatCode = null): array
    {
        $startedAt = microtime(true);
        $settings = $this->getAutomationSettings();

        $query = DB::table('ultra_b2b_category_mappings')
            ->where('category_id', '>', 0);

        if ($onlyCatCode !== null && $onlyCatCode !== '') {
            $query->where('ultra_category_code', $onlyCatCode);
        } else {
            $query->where('auto_import', 1);
        }

        $mappings = $query->orderBy('ultra_category_code')->get();

        if ($mappings->isEmpty()) {
            $summary = 'Nu există categorii Ultra asociate cu auto-import activat.';
            $this->recordSyncLog([
                'type' => 'auto_import',
                'trigger' => $trigger,
                'status' => 'ok',
                'summary' => $summary,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
            return ['categories_processed' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => 0, 'summary' => $summary];
        }

        $onlyInStock = (bool) $settings['import_only_in_stock'];
        $downloadImages = (bool) $settings['download_images'];

        $totalCreated = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;
        $totalErrors = 0;
        $logItems = [];
        $addLog = function (array $entry) use (&$logItems) {
            if (count($logItems) < 500) {
                $logItems[] = $entry;
            }
        };

        foreach ($mappings as $map) {
            $catIdentifier = $map->ultra_category_uuid ?: $map->ultra_category_code;
            $localCatId = (int) $map->category_id;
            $catLabel = $map->ultra_category_name ?: $map->ultra_category_code;

            try {
                // Fetch category products directly with limit=1000
                $allItems = [];
                $offset = 0;
                $pages = 0;
                while ($pages < 10) {
                    $pages++;
                    $q = ['category' => $catIdentifier, 'limit' => 1000, 'offset' => $offset];
                    if ($onlyInStock) {
                        $q['in_stock'] = 'true';
                    }
                    $batch = $this->apiRequest('GET', 'product', ['query' => $q, 'timeout' => 35]);
                    if (!is_array($batch) || empty($batch)) {
                        break;
                    }
                    foreach ($batch as $row) {
                        $allItems[] = $row;
                    }
                    if (count($batch) < 1000) {
                        break;
                    }
                    $offset += 1000;
                }

                $codes = array_values(array_filter(array_map(fn ($i) => (string) ($i['ultra_code'] ?? ''), $allItems)));
                $existingMap = !empty($codes)
                    ? Product::whereIn('ultra_code', $codes)->get()->keyBy('ultra_code')
                    : collect();

                foreach ($allItems as $item) {
                    $code = trim((string) ($item['ultra_code'] ?? ''));
                    if ($code === '') {
                        continue;
                    }

                    $names = $this->parseLocalizedName($item['product_name'] ?? '');
                    $sku = trim((string) ($item['article_code'] ?? $code));
                    $prices = $this->extractPrices($item);
                    $qty = (int) ($item['quantity'] ?? 0);
                    $active = $qty > 0 ? 1 : 0;

                    try {
                        if ($existingMap->has($code)) {
                            /** @var Product $existing */
                            $existing = $existingMap->get($code);
                            $oldActive = (int) $existing->active;
                            $pricesChanged = $this->applyPricesToProduct($existing, $prices);
                            $isActiveDiff = $oldActive !== $active;

                            if ($pricesChanged || $isActiveDiff) {
                                $existing->active = $active;
                                $existing->supplier = 'ultra';
                                $existing->save();
                                $totalUpdated++;
                                $addLog([
                                    'code' => $code,
                                    'sku' => $sku,
                                    'name' => $names['ro'],
                                    'local_id' => $existing->id,
                                    'folder' => $catLabel,
                                    'status' => 'updated',
                                    'reason' => 'Actualizat (Online: ' . ($prices['online_mdl'] ? number_format($prices['online_mdl'], 0) . ' MDL' : '—') . ', stoc: ' . $qty . ').',
                                ]);
                            } else {
                                $totalSkipped++;
                            }
                        } else {
                            if ($onlyInStock && $qty <= 0) {
                                $totalSkipped++;
                                continue;
                            }

                            $created = $this->createLocalProduct($item, $localCatId, $prices, $active, $downloadImages, false);
                            $totalCreated++;
                            $addLog([
                                'code' => $code,
                                'sku' => $sku,
                                'name' => $names['ro'],
                                'local_id' => $created['product']->id,
                                'folder' => $catLabel,
                                'status' => 'created',
                                'reason' => 'Importat nou (Online: ' . ($prices['online_mdl'] ? number_format($prices['online_mdl'], 0) . ' MDL' : '$' . number_format($prices['base_usd'], 2)) . ', stoc: ' . $qty . ', imagini: ' . $created['images_ok'] . '/' . $created['images_total'] . ').',
                            ]);
                        }
                    } catch (\Throwable $e) {
                        $totalErrors++;
                        Log::error('Ultra B2B auto-import product error (' . $code . '): ' . $e->getMessage());
                        $addLog([
                            'code' => $code,
                            'sku' => $sku,
                            'name' => $names['ro'],
                            'local_id' => null,
                            'folder' => $catLabel,
                            'status' => 'error',
                            'reason' => 'Eroare: ' . $e->getMessage(),
                        ]);
                    }
                }

                DB::table('ultra_b2b_category_mappings')
                    ->where('id', $map->id)
                    ->update(['last_imported_at' => now(), 'updated_at' => now()]);
            } catch (\Throwable $e) {
                $totalErrors++;
                Log::error('Ultra B2B auto-import category error (' . $catIdentifier . '): ' . $e->getMessage());
            }
        }

        $summary = sprintf(
            'Categorii mapate: %d | Produse noi: %d | Actualizate: %d | Sărite: %d | Erori: %d',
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
            'categories_processed' => $mappings->count(),
            'created_count' => $totalCreated,
            'updated_count' => $totalUpdated,
            'skipped_count' => $totalSkipped,
            'error_count' => $totalErrors,
            'summary' => $summary,
            'details' => ['items' => $logItems],
            'duration_ms' => $durationMs,
        ]);

        if ($trigger === 'cron' && !empty($settings['telegram_notify']) && ($totalCreated > 0 || $totalErrors > 0)) {
            $this->notifyTelegram(
                "📦 <b>Ultra B2B Auto-Import</b>\n" .
                "Categorii procesate: <b>{$mappings->count()}</b>\n" .
                "Produse noi: <b>{$totalCreated}</b> | Actualizate: <b>{$totalUpdated}</b> | Erori: <b>{$totalErrors}</b>\n" .
                "📅 " . now()->format('d.m.Y H:i')
            );
        }

        return [
            'categories_processed' => $mappings->count(),
            'created' => $totalCreated,
            'updated' => $totalUpdated,
            'skipped' => $totalSkipped,
            'errors' => $totalErrors,
            'summary' => $summary,
            'duration_ms' => $durationMs,
        ];
    }

    /**
     * Create a new Product row 100% compatible with Comp.MD storefront, PricingService & ProductFilterService.
     */
    private function createLocalProduct(
        array $item,
        int $categoryId,
        array $prices,
        int $active,
        bool $downloadImages,
        bool $forceImages
    ): array {
        $code = (string) ($item['ultra_code'] ?? '');
        $names = $this->parseLocalizedName($item['product_name'] ?? '');
        $nameRo = mb_strimwidth($names['ro'], 0, 240, '...');
        $nameRu = mb_strimwidth($names['ru'], 0, 240, '...');
        $shortName = mb_strimwidth($names['ro'], 0, 50, '...');

        $descLang = is_array($item['description_by_language'] ?? null) ? $item['description_by_language'] : [];
        $fullDescRo = trim((string) ($descLang['romanian'] ?? $item['description'] ?? $nameRo));
        $fullDescRu = trim((string) ($descLang['russian'] ?? $item['description'] ?? $nameRu));
        if ($fullDescRo === '') {
            $fullDescRo = $nameRo;
        }
        if ($fullDescRu === '') {
            $fullDescRu = $nameRu;
        }

        $slugBase = Str::slug($nameRo);
        if ($slugBase === '') {
            $slugBase = 'ultra-' . Str::slug($code ?: (string) time());
        }
        $keywords = mb_strimwidth(str_replace('-', ',', $slugBase), 0, 480, '');

        $lastProduct = Product::orderByDesc('id')->first(['id']);
        $nextId = $lastProduct ? ($lastProduct->id + 1) : 1;
        $slug = mb_strimwidth($nextId . '-' . $slugBase, 0, 245, '');
        if (Product::where('slug', $slug)->exists()) {
            $slug = mb_strimwidth($nextId . '-' . Str::slug($code) . '-' . $slugBase, 0, 245, '');
        }

        $imgUrls = is_array($item['image_urls'] ?? null) ? $item['image_urls'] : [];
        $downloadedFiles = [];
        if ($downloadImages && !empty($imgUrls)) {
            $dl = $this->downloadImages($imgUrls, $code, $forceImages);
            $downloadedFiles = $dl['files'];
        }

        $propsJson = !empty($item['property_groups'])
            ? $this->convertPropertyGroupsToJson($item['property_groups'], $item['brand']['name'] ?? null)
            : null;

        $product = new Product();
        $product->name = $shortName;
        $product->name_ro = $nameRo;
        $product->name_ru = $nameRu;
        $product->description = mb_strimwidth(strip_tags($fullDescRo), 0, 480, '');
        $product->description_ru = mb_strimwidth(strip_tags($fullDescRu), 0, 480, '');
        $product->keywords = $keywords;
        $product->slug = $slug;
        $product->sku = mb_strimwidth(trim((string) ($item['article_code'] ?? $code)), 0, 48, '');
        $product->ultra_code = $code;
        $product->ultra_uuid = !empty($item['ultra_uuid']) ? (string) $item['ultra_uuid'] : null;
        $product->supplier = 'ultra';
        $product->supplier_url = !empty($item['url']) ? mb_substr((string) $item['url'], 0, 500) : null;
        $product->img = json_encode($downloadedFiles);
        $product->img_qty = count($downloadedFiles);
        $product->text = $fullDescRo;
        $product->text_ru = $fullDescRu;
        $this->applyPricesToProduct($product, $prices);
        $product->garantie = $this->extractWarrantyFromProperties($item['property_groups'] ?? []);
        $product->product_info = $propsJson;
        $product->category_id = $categoryId;
        $product->user_id = Auth::id() ?? 1;
        $product->active = $active;
        $product->save();

        if ($propsJson !== null) {
            ProductFilterService::indexProduct($product);
        }

        return [
            'product' => $product,
            'images_ok' => count($downloadedFiles),
            'images_total' => count($imgUrls),
            'specs_ok' => $propsJson !== null,
        ];
    }

    /**
     * Enrich Ultra API product rows with local DB status for the Explorer UI.
     */
    private function enrichProductsWithLocalStatus(array $items): array
    {
        $codes = array_values(array_filter(array_map(fn ($p) => (string) ($p['ultra_code'] ?? ''), $items)));
        $localMap = [];
        if (!empty($codes)) {
            $localMap = Product::whereIn('ultra_code', $codes)
                ->get(['id', 'ultra_code', 'price', 'b2b_onlineprice', 'active', 'category_id', 'img_qty', 'product_info'])
                ->keyBy('ultra_code')
                ->all();
        }

        return array_map(function ($item) use ($localMap) {
            $code = (string) ($item['ultra_code'] ?? '');
            $local = $localMap[$code] ?? null;
            $names = $this->parseLocalizedName($item['product_name'] ?? '');
            $prices = $this->extractPrices($item);
            $imgUrls = is_array($item['image_urls'] ?? null) ? $item['image_urls'] : [];

            return [
                'ultra_code' => $code,
                'ultra_uuid' => $item['ultra_uuid'] ?? null,
                'article_code' => $item['article_code'] ?? '',
                'url' => $item['url'] ?? null,
                'name_ro' => $names['ro'],
                'name_ru' => $names['ru'],
                'brand' => $item['brand']['name'] ?? null,
                'quantity' => (int) ($item['quantity'] ?? 0),
                'dealer_usd' => $prices['dealer_usd'],
                'online_mdl' => $prices['online_mdl'],
                'promo_mdl' => $prices['promo_mdl'],
                'images_count' => count($imgUrls),
                'thumb_url' => $imgUrls[0] ?? null,
                'local' => $local ? [
                    'id' => $local->id,
                    'price' => (float) $local->price,
                    'online_mdl' => $local->b2b_onlineprice !== null ? (float) $local->b2b_onlineprice : null,
                    'active' => (int) $local->active,
                    'category_id' => (int) $local->category_id,
                    'img_qty' => (int) $local->img_qty,
                    'has_specs' => !empty($local->product_info),
                ] : null,
            ];
        }, $items);
    }

    /**
     * Parse Ultra's JSON-encoded localized product_name (e.g. '{"ro":"...","ru":"..."}').
     */
    public function parseLocalizedName($raw): array
    {
        if (is_array($raw)) {
            $ro = trim((string) ($raw['ro'] ?? $raw['ru'] ?? $raw['en'] ?? 'Produs Ultra'));
            $ru = trim((string) ($raw['ru'] ?? $raw['ro'] ?? $raw['en'] ?? $ro));
            return ['ro' => $ro ?: 'Produs Ultra', 'ru' => $ru ?: $ro];
        }

        $str = trim((string) $raw);
        if ($str !== '' && ($str[0] === '{' || $str[0] === '[')) {
            $decoded = json_decode($str, true);
            if (is_array($decoded)) {
                $ro = trim((string) ($decoded['ro'] ?? $decoded['ru'] ?? $decoded['en'] ?? ''));
                $ru = trim((string) ($decoded['ru'] ?? $decoded['ro'] ?? $decoded['en'] ?? ''));
                if ($ro !== '' || $ru !== '') {
                    return ['ro' => $ro ?: $ru, 'ru' => $ru ?: $ro];
                }
            }
        }

        $fallback = $str !== '' ? $str : 'Produs Ultra';
        return ['ro' => $fallback, 'ru' => $fallback];
    }

    /**
     * Extract normalized prices (base_usd, dealer_usd, online_mdl, promo_mdl) compatible with PricingService.
     */
    public function extractPrices(array $item): array
    {
        $rates = PricingService::getExchangeRates();
        $siteUsd = (float) ($rates['usd_sell'] ?? 18.5);
        if ($siteUsd <= 0) {
            $siteUsd = 18.5;
        }
        $siteEur = (float) ($rates['eur_sell'] ?? 20.0);
        if ($siteEur <= 0) {
            $siteEur = 20.0;
        }

        $fixed = $this->parsePriceObject($item['fixed_price'] ?? null, $siteUsd, $siteEur);
        $user = $this->parsePriceObject($item['user_price'] ?? null, $siteUsd, $siteEur);
        $promo = $this->parsePriceObject($item['promo_b2b'] ?? null, $siteUsd, $siteEur);

        $onlineMdl = $fixed['mdl'];
        $dealerUsd = $user['usd'];
        $baseUsd = $dealerUsd ?? $fixed['usd'] ?? ($onlineMdl !== null ? round($onlineMdl / $siteUsd, 2) : 0.0);

        // Per Ultra docs: promo_b2b presence alone does not guarantee an active discount
        $promoMdl = null;
        if ($promo['mdl'] !== null && $promo['mdl'] > 0) {
            if ($onlineMdl === null || $promo['mdl'] < $onlineMdl) {
                $promoMdl = $promo['mdl'];
            }
        }

        return [
            'base_usd' => round((float) $baseUsd, 2),
            'dealer_usd' => $dealerUsd !== null ? round($dealerUsd, 2) : null,
            'online_mdl' => $onlineMdl !== null ? round($onlineMdl, 2) : null,
            'promo_mdl' => $promoMdl !== null ? round($promoMdl, 2) : null,
        ];
    }

    private function parsePriceObject($raw, float $siteUsd, float $siteEur): array
    {
        if ($raw === null || $raw === '' || $raw === false) {
            return ['mdl' => null, 'usd' => null];
        }

        if (is_numeric($raw)) {
            $amt = (float) $raw;
            if ($amt <= 0) {
                return ['mdl' => null, 'usd' => null];
            }
            // Bare numeric price in Ultra is typically MDL
            return ['mdl' => round($amt, 2), 'usd' => round($amt / $siteUsd, 2)];
        }

        if (!is_array($raw)) {
            return ['mdl' => null, 'usd' => null];
        }

        $amt = isset($raw['amount']) ? (float) $raw['amount'] : (isset($raw['price']) ? (float) $raw['price'] : 0.0);
        if ($amt <= 0) {
            return ['mdl' => null, 'usd' => null];
        }

        $curr = $raw['currency'] ?? null;
        $currName = is_array($curr)
            ? strtoupper(trim((string) ($curr['name'] ?? $curr['code'] ?? 'MDL')))
            : strtoupper(trim((string) ($curr ?? 'MDL')));
        $apiRate = is_array($curr) && !empty($curr['rate']) ? (float) $curr['rate'] : 0.0;

        if ($currName === 'USD' || $currName === '840') {
            $rate = $apiRate > 0 ? $apiRate : $siteUsd;
            return ['mdl' => round($amt * $rate, 2), 'usd' => round($amt, 2)];
        }

        if ($currName === 'EUR' || $currName === '978') {
            $rate = $apiRate > 0 ? $apiRate : $siteEur;
            $mdl = round($amt * $rate, 2);
            return ['mdl' => $mdl, 'usd' => round($mdl / $siteUsd, 2)];
        }

        // Default: MDL (498)
        return ['mdl' => round($amt, 2), 'usd' => round($amt / $siteUsd, 2)];
    }

    private function applyPricesToProduct(Product $product, array $prices): bool
    {
        $changed = false;

        $newBaseUsd = (float) ($prices['base_usd'] ?? 0);
        if ($product->price === null || abs((float) $product->price - $newBaseUsd) >= 0.01) {
            $product->price = $newBaseUsd;
            $changed = true;
        }

        if ($prices['dealer_usd'] !== null) {
            if ($product->b2b_price === null || abs((float) $product->b2b_price - (float) $prices['dealer_usd']) >= 0.01) {
                $product->b2b_price = $prices['dealer_usd'];
                $changed = true;
            }
        }

        if ($prices['online_mdl'] !== null) {
            if ($product->b2b_onlineprice === null || abs((float) $product->b2b_onlineprice - (float) $prices['online_mdl']) >= 0.01) {
                $product->b2b_onlineprice = $prices['online_mdl'];
                $changed = true;
            }
        }

        $oldPromo = $product->b2b_promoprice !== null ? (float) $product->b2b_promoprice : null;
        $newPromo = $prices['promo_mdl'];
        if ($newPromo === null && $oldPromo !== null) {
            $product->b2b_promoprice = null;
            $product->b2b_promoprice_currency = null;
            $changed = true;
        } elseif ($newPromo !== null && ($oldPromo === null || abs($oldPromo - (float) $newPromo) >= 0.01)) {
            $product->b2b_promoprice = $newPromo;
            $product->b2b_promoprice_currency = 'MDL';
            $changed = true;
        }

        return $changed;
    }

    /**
     * Convert Ultra property_groups into Comp.MD's standard product_info JSON format
     * so product_description.blade.php and ProductFilterService work identically!
     */
    public function convertPropertyGroupsToJson($propertyGroups, ?string $brandName = null): ?string
    {
        if (!is_array($propertyGroups)) {
            $propertyGroups = [];
        }

        $flat = [];
        $order = 1;

        if ($brandName !== null && trim($brandName) !== '') {
            $flat[] = [
                'propertyNameRom' => 'Producător',
                'propertyNameRus' => 'Производитель',
                'descriptionRom' => trim($brandName),
                'description' => trim($brandName),
                'webVisible' => 1,
                'sortOrder' => $order++,
            ];
        }

        foreach ($propertyGroups as $group) {
            $props = $group['properties'] ?? $group['items'] ?? [];
            if (!is_array($props)) {
                continue;
            }
            foreach ($props as $prop) {
                $pName = $this->extractLocalizedPair($prop['property_name'] ?? $prop['name'] ?? '');
                $pVal = $this->extractLocalizedPair($prop['value_name'] ?? $prop['value'] ?? '');

                if ($pName['ro'] === '' || $pVal['ro'] === '') {
                    continue;
                }

                $flat[] = [
                    'propertyNameRom' => $pName['ro'],
                    'propertyNameRus' => $pName['ru'],
                    'descriptionRom' => $pVal['ro'],
                    'description' => $pVal['ru'],
                    'webVisible' => 1,
                    'sortOrder' => (int) ($prop['sort_order'] ?? $order),
                ];
                $order++;
            }
        }

        return count($flat) > 0 ? json_encode($flat, JSON_UNESCAPED_UNICODE) : null;
    }

    private function extractLocalizedPair($val): array
    {
        if (is_bool($val)) {
            return ['ro' => $val ? 'Da' : 'Nu', 'ru' => $val ? 'Да' : 'Нет'];
        }
        if (is_array($val)) {
            $ro = trim((string) ($val['ro'] ?? $val['romanian'] ?? $val['ru'] ?? $val['russian'] ?? $val['en'] ?? ''));
            $ru = trim((string) ($val['ru'] ?? $val['russian'] ?? $val['ro'] ?? $val['romanian'] ?? $val['en'] ?? ''));
            return ['ro' => $ro ?: $ru, 'ru' => $ru ?: $ro];
        }
        $str = trim((string) $val);
        if ($str !== '' && $str[0] === '{') {
            $dec = json_decode($str, true);
            if (is_array($dec)) {
                return $this->extractLocalizedPair($dec);
            }
        }
        return ['ro' => $str, 'ru' => $str];
    }

    private function extractWarrantyFromProperties($propertyGroups): int
    {
        if (!is_array($propertyGroups)) {
            return 0;
        }
        foreach ($propertyGroups as $g) {
            foreach (($g['properties'] ?? $g['items'] ?? []) as $prop) {
                $name = mb_strtolower($this->extractLocalizedPair($prop['property_name'] ?? $prop['name'] ?? '')['ro']);
                if (strpos($name, 'garan') !== false || strpos($name, 'warrant') !== false) {
                    $val = $this->extractLocalizedPair($prop['value_name'] ?? $prop['value'] ?? '')['ro'];
                    $digits = preg_replace('/[^0-9]/', '', $val);
                    if ($digits !== '') {
                        return (int) $digits;
                    }
                }
            }
        }
        return 0;
    }

    /**
     * Download HTTPS product images safely into storage/app/public/products/.
     */
    private function downloadImages(array $urls, string $ultraCode, bool $forceRedownload = false): array
    {
        $saved = [];
        $failed = [];
        $safeCode = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $ultraCode) ?: 'img';

        $idx = 1;
        foreach (array_slice($urls, 0, 12) as $url) {
            $url = trim((string) $url);
            if ($url === '' || stripos($url, 'http') !== 0) {
                continue;
            }

            $pathExt = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
            $ext = in_array($pathExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) ? $pathExt : 'jpg';
            $filename = 'ultra_' . $safeCode . '_' . $idx . '.' . $ext;
            $storagePath = 'public/products/' . $filename;
            $idx++;

            if (!$forceRedownload && Storage::exists($storagePath)) {
                $saved[] = $filename;
                continue;
            }

            try {
                $resp = $this->http->get($url, ['timeout' => 15, 'http_errors' => false]);
                if ($resp->getStatusCode() === 200) {
                    $binary = (string) $resp->getBody();
                    if (strlen($binary) > 100) {
                        Storage::put($storagePath, $binary);
                        $saved[] = $filename;
                        continue;
                    }
                }
                $failed[] = $url;
            } catch (\Throwable $e) {
                $failed[] = $url;
            }
        }

        return ['files' => $saved, 'failed' => $failed];
    }

    public function getAutomationSettings(): array
    {
        $defaults = [
            'auto_sync_enabled' => true,
            'auto_import_enabled' => true,
            'import_only_in_stock' => true,
            'download_images' => true,
            'telegram_notify' => true,
        ];

        $raw = $this->getSyncState('automation_settings');
        if (!$raw) {
            return $defaults;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? array_merge($defaults, $decoded) : $defaults;
    }

    public function saveAutomationSettings(array $input): array
    {
        $current = $this->getAutomationSettings();
        $clean = [
            'auto_sync_enabled' => (bool) ($input['auto_sync_enabled'] ?? $current['auto_sync_enabled']),
            'auto_import_enabled' => (bool) ($input['auto_import_enabled'] ?? $current['auto_import_enabled']),
            'import_only_in_stock' => (bool) ($input['import_only_in_stock'] ?? $current['import_only_in_stock']),
            'download_images' => (bool) ($input['download_images'] ?? $current['download_images']),
            'telegram_notify' => (bool) ($input['telegram_notify'] ?? $current['telegram_notify']),
        ];
        $this->setSyncState('automation_settings', json_encode($clean));
        return $clean;
    }

    public function recordSyncLog(array $data): void
    {
        try {
            DB::table('ultra_b2b_sync_logs')->insert([
                'type' => $data['type'] ?? 'stock_sync',
                'trigger' => $data['trigger'] ?? 'manual',
                'status' => $data['status'] ?? 'ok',
                'categories_processed' => (int) ($data['categories_processed'] ?? 0),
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
            Log::warning('Ultra B2B recordSyncLog failed: ' . $e->getMessage());
        }
    }

    public function getRecentLogs(int $limit = 20): array
    {
        return DB::table('ultra_b2b_sync_logs')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'type' => $r->type,
                'trigger' => $r->trigger,
                'status' => $r->status,
                'categories_processed' => (int) $r->categories_processed,
                'created_count' => (int) $r->created_count,
                'updated_count' => (int) $r->updated_count,
                'skipped_count' => (int) $r->skipped_count,
                'error_count' => (int) $r->error_count,
                'summary' => $r->summary,
                'duration_ms' => (int) $r->duration_ms,
                'created_at' => $r->created_at,
            ])
            ->all();
    }

    public function getLogDetails(int $id): ?array
    {
        $row = DB::table('ultra_b2b_sync_logs')->where('id', $id)->first();
        if (!$row) {
            return null;
        }
        $details = $row->details ? json_decode($row->details, true) : [];
        return [
            'id' => (int) $row->id,
            'type' => $row->type,
            'trigger' => $row->trigger,
            'status' => $row->status,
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
        return DB::table('ultra_b2b_sync_logs')->delete();
    }

    private function notifyTelegram(string $message): void
    {
        try {
            if (class_exists(\App\Services\TelegramService::class)) {
                \App\Services\TelegramService::send($message);
            }
        } catch (\Throwable $e) {
            Log::warning('Ultra B2B Telegram notify failed: ' . $e->getMessage());
        }
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return mb_substr($email, 0, 3) . '***';
        }
        return mb_substr($parts[0], 0, 3) . '***@' . $parts[1];
    }

    public function getSyncState(string $key): ?string
    {
        $row = DB::table('ultra_b2b_sync_state')->where('key', $key)->first();
        return $row ? $row->value : null;
    }

    public function setSyncState(string $key, ?string $value): void
    {
        DB::table('ultra_b2b_sync_state')->updateOrInsert(
            ['key' => $key],
            ['value' => $value, 'updated_at' => now(), 'created_at' => now()]
        );
    }
}
