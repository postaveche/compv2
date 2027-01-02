<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\B2BAccentV2Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class B2BAccentV2Controller extends Controller
{
    private B2BAccentV2Service $b2b;

    public function __construct(B2BAccentV2Service $b2b)
    {
        $this->b2b = $b2b;
    }

    /**
     * Main B2B Accent V2 dashboard & explorer view.
     */
    public function index()
    {
        $localCategories = $this->buildCategoryOptions();

        $stats = [
            'total_b2b' => Product::whereNotNull('b2b_code')->count(),
            'active_b2b' => Product::whereNotNull('b2b_code')->where('active', 1)->count(),
            'inactive_b2b' => Product::whereNotNull('b2b_code')->where('active', 0)->count(),
            'mapped_folders' => DB::table('b2b_v2_folder_mappings')->count(),
        ];

        $status = $this->b2b->getStatusInfo();
        $automationSettings = $this->b2b->getAutomationSettings();

        return view('admin.import_v2.index', [
            'localCategories' => $localCategories,
            'stats' => $stats,
            'status' => $status,
            'automationSettings' => $automationSettings,
        ]);
    }

    /**
     * AJAX: Return B2B folder list enriched with saved local category mappings and imported product counts.
     */
    public function apiFolders(Request $request): JsonResponse
    {
        try {
            $force = $request->boolean('refresh', false);
            $folders = $this->b2b->getFolders($force);

            $mappings = DB::table('b2b_v2_folder_mappings')
                ->get()
                ->keyBy('b2b_folder_code');

            $categoryNames = Category::pluck('name', 'id');

            $importedCounts = Product::whereNotNull('b2b_parentcode')
                ->selectRaw('b2b_parentcode, COUNT(*) as total, SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as active_count')
                ->groupBy('b2b_parentcode')
                ->get()
                ->keyBy('b2b_parentcode');

            $enriched = array_map(function ($f) use ($mappings, $categoryNames, $importedCounts) {
                $code = (int) ($f['code'] ?? 0);
                $mapping = $mappings->get($code);
                $counts = $importedCounts->get($code);

                return [
                    'code' => $code,
                    'parentcode' => $f['parentcode'] !== null ? (int) $f['parentcode'] : null,
                    'hardname' => $f['hardname'] ?? '',
                    'hardshortnameRom' => $f['hardshortnameRom'] ?? null,
                    'hardshortnameRus' => $f['hardshortnameRus'] ?? null,
                    'treelevel' => (int) ($f['treelevel'] ?? 0),
                    'mapped_category_id' => $mapping ? (int) $mapping->category_id : null,
                    'mapped_category_name' => $mapping ? ($categoryNames[$mapping->category_id] ?? ('#' . $mapping->category_id)) : null,
                    'auto_import' => $mapping ? (bool) ($mapping->auto_import ?? true) : false,
                    'last_imported_at' => $mapping ? $mapping->last_imported_at : null,
                    'imported_total' => $counts ? (int) $counts->total : 0,
                    'imported_active' => $counts ? (int) $counts->active_count : 0,
                ];
            }, $folders);

            return response()->json([
                'ok' => true,
                'folders' => $enriched,
                'status' => $this->b2b->getStatusInfo(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AJAX: Preview products inside a B2B folder (with live stock & local DB comparison).
     */
    public function apiFolderProducts(Request $request, int $folderCode): JsonResponse
    {
        try {
            $includeStock = $request->boolean('stock', true);
            $products = $this->b2b->getFolderProducts($folderCode, $includeStock);

            $mapping = DB::table('b2b_v2_folder_mappings')
                ->where('b2b_folder_code', $folderCode)
                ->first();

            return response()->json([
                'ok' => true,
                'folder_code' => $folderCode,
                'mapped_category_id' => $mapping ? (int) $mapping->category_id : null,
                'last_imported_at' => $mapping ? $mapping->last_imported_at : null,
                'products' => $products,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AJAX: Save or remove B2B folder -> local category mapping.
     */
    public function apiSaveMapping(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'b2b_folder_code' => 'required|integer|min:1',
            'b2b_folder_name' => 'nullable|string|max:255',
            'category_id' => 'nullable|integer|min:0',
            'allow_overwrite' => 'nullable|boolean',
        ]);

        $folderCode = (int) $validated['b2b_folder_code'];
        $categoryId = isset($validated['category_id']) ? (int) $validated['category_id'] : 0;
        $allowOverwrite = $request->boolean('allow_overwrite', true);

        if ($categoryId <= 0) {
            DB::table('b2b_v2_folder_mappings')->where('b2b_folder_code', $folderCode)->delete();
            return response()->json(['ok' => true, 'mapped_category_id' => null, 'message' => 'Maparea a fost ștearsă.']);
        }

        $category = Category::find($categoryId);
        if (!$category) {
            return response()->json(['ok' => false, 'message' => 'Categoria locală nu există.'], 422);
        }

        if (!$allowOverwrite) {
            $existing = DB::table('b2b_v2_folder_mappings')->where('b2b_folder_code', $folderCode)->first();
            if ($existing) {
                $existingCat = Category::find($existing->category_id);
                $existingName = $existingCat ? $existingCat->name : ('#' . $existing->category_id);
                return response()->json([
                    'ok' => false,
                    'message' => "Această categorie B2B (#{$folderCode}) este deja mapată la «{$existingName}». Șterge asocierea existentă dacă vrei să o muți.",
                ], 422);
            }
        }

        DB::table('b2b_v2_folder_mappings')->updateOrInsert(
            ['b2b_folder_code' => $folderCode],
            [
                'b2b_folder_name' => $validated['b2b_folder_name'] ?? null,
                'category_id' => $categoryId,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json([
            'ok' => true,
            'mapped_category_id' => $categoryId,
            'mapped_category_name' => $category->name,
            'message' => 'Maparea a fost salvată.',
        ]);
    }

    /**
     * AJAX: Import a small batch of selected B2B product codes.
     */
    public function apiImportBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'codes' => 'required|array|min:1|max:20',
            'codes.*' => 'integer|min:1',
            'category_id' => 'required|integer|exists:category,id',
            'folder_code' => 'nullable|integer|min:1',
            'folder_name' => 'nullable|string|max:255',
            'save_mapping' => 'nullable|boolean',
            'download_images' => 'nullable|boolean',
            'force_images' => 'nullable|boolean',
            'fetch_properties' => 'nullable|boolean',
            'update_existing' => 'nullable|boolean',
            'update_category' => 'nullable|boolean',
            'price_field' => 'nullable|in:dprice1,price1,price',
            'active_mode' => 'nullable|in:inpricelist,stock_only,stock_or_order',
        ]);

        @set_time_limit(120);

        try {
            $categoryId = (int) $validated['category_id'];

            if (!empty($validated['folder_code']) && $request->boolean('save_mapping', true)) {
                DB::table('b2b_v2_folder_mappings')->updateOrInsert(
                    ['b2b_folder_code' => (int) $validated['folder_code']],
                    [
                        'b2b_folder_name' => $validated['folder_name'] ?? null,
                        'category_id' => $categoryId,
                        'last_imported_at' => now(),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            $results = $this->b2b->importProductsByCodes($validated['codes'], $categoryId, [
                'download_images' => $request->boolean('download_images', true),
                'force_images' => $request->boolean('force_images', false),
                'fetch_properties' => $request->boolean('fetch_properties', true),
                'update_existing' => $request->boolean('update_existing', true),
                'update_category' => $request->boolean('update_category', false),
                'price_field' => $validated['price_field'] ?? 'dprice1',
                'active_mode' => $validated['active_mode'] ?? 'stock_or_order',
            ]);

            return response()->json([
                'ok' => true,
                'results' => $results,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AJAX: Search a product directly in B2B by SKU (articul) or B2B code (id).
     */
    public function apiSearchProduct(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => 'required|string|min:1|max:120',
            'type' => 'required|in:articul,id',
        ]);

        try {
            $results = $this->b2b->searchProduct($validated['query'], $validated['type']);
            return response()->json([
                'ok' => true,
                'products' => $results,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AJAX: Run incremental or full price & stock sync using catalogandstock/{transaction_id}.
     */
    public function apiSyncIncremental(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_sync' => 'nullable|boolean',
            'price_field' => 'nullable|in:dprice1,price1,price',
            'active_mode' => 'nullable|in:inpricelist,stock_only,stock_or_order',
        ]);

        @set_time_limit(180);

        try {
            $report = $this->b2b->syncCatalogAndStock([
                'full_sync' => $request->boolean('full_sync', false),
                'price_field' => $validated['price_field'] ?? 'dprice1',
                'active_mode' => $validated['active_mode'] ?? 'stock_or_order',
            ]);

            return response()->json([
                'ok' => true,
                'report' => $report,
                'status' => $this->b2b->getStatusInfo(),
                'stats' => [
                    'total_b2b' => Product::whereNotNull('b2b_code')->count(),
                    'active_b2b' => Product::whereNotNull('b2b_code')->where('active', 1)->count(),
                    'inactive_b2b' => Product::whereNotNull('b2b_code')->where('active', 0)->count(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AJAX: Return all saved local<->B2B mappings, automation settings, and recent sync logs.
     */
    public function apiMappings(): JsonResponse
    {
        $allCats = Category::all(['id', 'name', 'subcat'])->keyBy('id');

        $buildCatChain = function (int $catId) use ($allCats): array {
            $chain = [];
            $curr = $allCats->get($catId);
            $guard = 0;
            while ($curr && $guard < 10) {
                array_unshift($chain, ['id' => (int) $curr->id, 'name' => $curr->name]);
                $parentId = (int) $curr->subcat;
                $curr = ($parentId > 0 && $parentId !== (int) $curr->id) ? $allCats->get($parentId) : null;
                $guard++;
            }
            if (empty($chain)) {
                $chain = [['id' => $catId, 'name' => '#' . $catId]];
            }
            return $chain;
        };

        $importedCounts = Product::whereNotNull('b2b_parentcode')
            ->selectRaw('b2b_parentcode, COUNT(*) as total, SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as active_count')
            ->groupBy('b2b_parentcode')
            ->get()
            ->keyBy('b2b_parentcode');

        $mappings = DB::table('b2b_v2_folder_mappings')
            ->orderBy('category_id')
            ->orderBy('b2b_folder_name')
            ->get()
            ->map(function ($m) use ($buildCatChain, $importedCounts) {
                $cnt = $importedCounts->get($m->b2b_folder_code);
                $chain = $buildCatChain((int) $m->category_id);
                $root = $chain[0];
                $pathStr = implode(' → ', array_column($chain, 'name'));
                $subPathStr = count($chain) > 1
                    ? implode(' → ', array_column(array_slice($chain, 1), 'name'))
                    : $root['name'];

                return [
                    'id' => (int) $m->id,
                    'b2b_folder_code' => (int) $m->b2b_folder_code,
                    'b2b_folder_name' => $m->b2b_folder_name ?: ('#' . $m->b2b_folder_code),
                    'category_id' => (int) $m->category_id,
                    'category_name' => end($chain)['name'],
                    'root_category_id' => (int) $root['id'],
                    'root_category_name' => $root['name'],
                    'category_path' => $pathStr,
                    'category_subpath' => $subPathStr,
                    'category_depth' => count($chain) - 1,
                    'auto_import' => (bool) ($m->auto_import ?? true),
                    'last_imported_at' => $m->last_imported_at,
                    'imported_total' => $cnt ? (int) $cnt->total : 0,
                    'imported_active' => $cnt ? (int) $cnt->active_count : 0,
                ];
            })
            ->sortBy(fn ($m) => mb_strtolower($m['category_path'] . '|' . $m['b2b_folder_name']))
            ->values()
            ->all();

        return response()->json([
            'ok' => true,
            'mappings' => $mappings,
            'settings' => $this->b2b->getAutomationSettings(),
            'logs' => $this->b2b->getRecentLogs(20),
            'stats' => [
                'total_b2b' => Product::whereNotNull('b2b_code')->count(),
                'active_b2b' => Product::whereNotNull('b2b_code')->where('active', 1)->count(),
                'inactive_b2b' => Product::whereNotNull('b2b_code')->where('active', 0)->count(),
                'mapped_folders' => count($mappings),
            ],
        ]);
    }

    /**
     * AJAX: Toggle auto_import ON/OFF for a mapped B2B folder.
     */
    public function apiToggleMappingAutoImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'b2b_folder_code' => 'required|integer|min:1',
            'auto_import' => 'required|boolean',
        ]);

        DB::table('b2b_v2_folder_mappings')
            ->where('b2b_folder_code', (int) $validated['b2b_folder_code'])
            ->update([
                'auto_import' => $request->boolean('auto_import') ? 1 : 0,
                'updated_at' => now(),
            ]);

        return response()->json([
            'ok' => true,
            'message' => 'Setarea auto-import a fost actualizată.',
        ]);
    }

    /**
     * AJAX: Save global automation settings.
     */
    public function apiSaveSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'auto_sync_enabled' => 'required|boolean',
            'auto_import_enabled' => 'required|boolean',
            'price_field' => 'required|in:dprice1,price1,price',
            'active_mode' => 'required|in:inpricelist,stock_only,stock_or_order',
            'import_only_available' => 'required|boolean',
            'download_images' => 'required|boolean',
            'fetch_properties' => 'required|boolean',
            'telegram_notify' => 'required|boolean',
        ]);

        $saved = $this->b2b->saveAutomationSettings($validated);

        return response()->json([
            'ok' => true,
            'settings' => $saved,
            'message' => 'Setările de automatizare au fost salvate.',
        ]);
    }

    /**
     * AJAX: Trigger auto-import manually for all mapped folders (or a single mapped folder).
     */
    public function apiRunAutoImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'folder_code' => 'nullable|integer|min:1',
        ]);

        @set_time_limit(300);

        try {
            $onlyFolder = isset($validated['folder_code']) ? (int) $validated['folder_code'] : null;
            $report = $this->b2b->runAutoImportMappedFolders('manual', $onlyFolder);

            return response()->json([
                'ok' => true,
                'report' => $report,
                'logs' => $this->b2b->getRecentLogs(20),
                'stats' => [
                    'total_b2b' => Product::whereNotNull('b2b_code')->count(),
                    'active_b2b' => Product::whereNotNull('b2b_code')->where('active', 1)->count(),
                    'inactive_b2b' => Product::whereNotNull('b2b_code')->where('active', 0)->count(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * AJAX: Return detailed per-product breakdown for a single sync/import log entry.
     */
    public function apiLogDetails(int $id): JsonResponse
    {
        $log = $this->b2b->getLogDetails($id);
        if (!$log) {
            return response()->json(['ok' => false, 'message' => 'Logul nu a fost găsit.'], 404);
        }

        return response()->json([
            'ok' => true,
            'log' => $log,
        ]);
    }

    /**
     * AJAX: Clear sync/import logs history.
     */
    public function apiClearLogs(): JsonResponse
    {
        $deleted = $this->b2b->clearLogs();
        return response()->json([
            'ok' => true,
            'deleted' => $deleted,
            'message' => "Istoricul a fost curățat ({$deleted} intrări).",
        ]);
    }

    /**
     * AJAX: Refresh B2B V2 caches.
     */
    public function apiRefreshCache(Request $request): JsonResponse
    {
        try {
            $includeGuid = $request->boolean('include_guid', false);
            $this->b2b->clearCache($includeGuid);
            $this->b2b->getGuid($includeGuid);

            return response()->json([
                'ok' => true,
                'message' => 'Cache-ul B2B V2 a fost reîmprospătat.',
                'status' => $this->b2b->getStatusInfo(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Build hierarchical list of local categories for a clean <select> dropdown.
     */
    private function buildCategoryOptions(): array
    {
        $all = Category::where('active', 1)->orderBy('name')->get(['id', 'name', 'subcat']);
        $byParent = $all->groupBy('subcat');

        $result = [];
        $walk = function ($parentId, int $depth) use (&$walk, $byParent, &$result) {
            $children = $byParent->get($parentId, collect());
            foreach ($children as $cat) {
                $prefix = $depth > 0 ? str_repeat('— ', $depth) : '';
                $result[] = [
                    'id' => (int) $cat->id,
                    'name' => $cat->name,
                    'label' => $prefix . $cat->name,
                    'depth' => $depth,
                ];
                $walk($cat->id, $depth + 1);
            }
        };

        $walk(0, 0);

        // Include any orphan categories whose subcat doesn't match 0 or an existing id
        $addedIds = array_column($result, 'id');
        foreach ($all as $cat) {
            if (!in_array((int) $cat->id, $addedIds, true)) {
                $result[] = [
                    'id' => (int) $cat->id,
                    'name' => $cat->name,
                    'label' => $cat->name,
                    'depth' => 0,
                ];
            }
        }

        return $result;
    }
}
