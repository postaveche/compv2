<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\UltraB2BService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UltraB2BController extends Controller
{
    private UltraB2BService $ultra;

    public function __construct(UltraB2BService $ultra)
    {
        $this->ultra = $ultra;
    }

    public function index()
    {
        $categories = Category::where('active', 1)->orderBy('name')->get(['id', 'name', 'name_ru', 'subcat', 'active']);
        $mappings = DB::table('ultra_b2b_category_mappings')
            ->orderBy('ultra_category_name')
            ->get()
            ->keyBy('ultra_category_code');

        return view('admin.ultra_b2b.index', [
            'categories' => $categories,
            'mappings' => $mappings,
            'status' => $this->ultra->getStatusInfo(),
            'automationSettings' => $this->ultra->getAutomationSettings(),
            'recentLogs' => $this->ultra->getRecentLogs(20),
        ]);
    }

    public function apiHealth()
    {
        try {
            $health = $this->ultra->testHealth();
            return response()->json([
                'ok' => true,
                'health' => $health,
                'status' => $this->ultra->getStatusInfo(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
                'status' => $this->ultra->getStatusInfo(),
            ], 500);
        }
    }

    public function apiCategories(Request $request)
    {
        try {
            $force = $request->boolean('refresh', false);
            $cats = $this->ultra->getCategories($force);
            $mappings = DB::table('ultra_b2b_category_mappings')
                ->get()
                ->keyBy('ultra_category_code');

            $enriched = array_map(function ($c) use ($mappings) {
                $code = (string) ($c['code'] ?? $c['uuid'] ?? '');
                $map = $mappings->get($code);
                $nameArr = is_array($c['name'] ?? null) ? $c['name'] : ['ro' => (string) ($c['name'] ?? $code), 'ru' => ''];
                return [
                    'code' => $code,
                    'uuid' => (string) ($c['uuid'] ?? ''),
                    'parent_uuid' => !empty($c['parent_category_code']) ? (string) $c['parent_category_code'] : null,
                    'name_ro' => (string) ($nameArr['ro'] ?? $nameArr['ru'] ?? $code),
                    'name_ru' => (string) ($nameArr['ru'] ?? ''),
                    'product_count' => (int) ($c['product_count'] ?? 0),
                    'mapped_category_id' => $map ? (int) $map->category_id : null,
                    'auto_import' => $map ? (bool) $map->auto_import : false,
                ];
            }, $cats);

            return response()->json([
                'ok' => true,
                'categories' => $enriched,
                'status' => $this->ultra->getStatusInfo(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
                'status' => $this->ultra->getStatusInfo(),
            ], 500);
        }
    }

    public function apiCategoryProducts(Request $request)
    {
        $catId = trim((string) $request->query('category', ''));
        if ($catId === '') {
            return response()->json(['ok' => false, 'message' => 'Selectează o categorie Ultra.'], 422);
        }

        try {
            $inStockOnly = $request->boolean('in_stock', false);
            $products = $this->ultra->getCategoryProducts($catId, $inStockOnly);
            return response()->json([
                'ok' => true,
                'products' => $products,
                'status' => $this->ultra->getStatusInfo(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
                'status' => $this->ultra->getStatusInfo(),
            ], 500);
        }
    }

    public function apiSearchProduct(Request $request)
    {
        $validated = $request->validate([
            'query' => 'required|string|max:120',
        ]);

        try {
            $products = $this->ultra->searchProduct($validated['query']);
            return response()->json([
                'ok' => true,
                'products' => $products,
                'status' => $this->ultra->getStatusInfo(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function apiImportBatch(Request $request)
    {
        $validated = $request->validate([
            'codes' => 'required|array|min:1|max:500',
            'codes.*' => 'string|max:64',
            'category_id' => 'required|integer|exists:category,id',
            'download_images' => 'nullable|boolean',
            'force_images' => 'nullable|boolean',
            'update_existing' => 'nullable|boolean',
            'update_category' => 'nullable|boolean',
        ]);

        @set_time_limit(300);

        try {
            $results = $this->ultra->importProductsByCodes(
                $validated['codes'],
                (int) $validated['category_id'],
                [
                    'download_images' => $request->boolean('download_images', true),
                    'force_images' => $request->boolean('force_images', false),
                    'update_existing' => $request->boolean('update_existing', true),
                    'update_category' => $request->boolean('update_category', false),
                ]
            );

            return response()->json([
                'ok' => true,
                'results' => $results,
                'status' => $this->ultra->getStatusInfo(),
                'logs' => $this->ultra->getRecentLogs(20),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function apiSaveMapping(Request $request)
    {
        $validated = $request->validate([
            'ultra_category_code' => 'required|string|max:64',
            'ultra_category_uuid' => 'nullable|string|max:64',
            'ultra_category_name' => 'nullable|string|max:255',
            'category_id' => 'nullable|integer',
            'auto_import' => 'nullable|boolean',
            'prevent_duplicate' => 'nullable|boolean',
        ]);

        $catCode = trim($validated['ultra_category_code']);
        $categoryId = $validated['category_id'] ?? null;

        if ($categoryId === null || (int) $categoryId <= 0) {
            DB::table('ultra_b2b_category_mappings')->where('ultra_category_code', $catCode)->delete();
            return response()->json(['ok' => true, 'deleted' => true]);
        }

        if (!Category::where('id', (int) $categoryId)->exists()) {
            return response()->json(['ok' => false, 'message' => 'Categoria locală selectată nu există.'], 422);
        }

        if ($request->boolean('prevent_duplicate', false)) {
            $existing = DB::table('ultra_b2b_category_mappings')
                ->where('ultra_category_code', $catCode)
                ->first();
            if ($existing && (int) $existing->category_id > 0) {
                $mappedCat = Category::find($existing->category_id);
                $mappedName = $mappedCat ? $mappedCat->name : ('#' . $existing->category_id);
                return response()->json([
                    'ok' => false,
                    'duplicate' => true,
                    'message' => "Categoria Ultra [{$catCode}] este deja mapată la «{$mappedName}».",
                ], 409);
            }
        }

        DB::table('ultra_b2b_category_mappings')->updateOrInsert(
            ['ultra_category_code' => $catCode],
            [
                'ultra_category_uuid' => $validated['ultra_category_uuid'] ?? null,
                'ultra_category_name' => $validated['ultra_category_name'] ?? null,
                'category_id' => (int) $categoryId,
                'auto_import' => $request->has('auto_import') ? ($request->boolean('auto_import') ? 1 : 0) : 1,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return response()->json(['ok' => true]);
    }

    public function apiMappings()
    {
        $cats = Category::all(['id', 'name', 'subcat'])->keyBy('id');
        $rows = DB::table('ultra_b2b_category_mappings')
            ->where('category_id', '>', 0)
            ->orderBy('ultra_category_name')
            ->get()
            ->map(function ($m) use ($cats) {
                $c = $cats->get($m->category_id);
                return [
                    'id' => (int) $m->id,
                    'ultra_category_code' => (string) $m->ultra_category_code,
                    'ultra_category_uuid' => $m->ultra_category_uuid,
                    'ultra_category_name' => $m->ultra_category_name ?: $m->ultra_category_code,
                    'category_id' => (int) $m->category_id,
                    'category_name' => $c ? $c->name : ('#' . $m->category_id),
                    'auto_import' => (bool) $m->auto_import,
                    'last_imported_at' => $m->last_imported_at,
                ];
            })
            ->values();

        return response()->json(['ok' => true, 'mappings' => $rows]);
    }

    public function apiToggleMappingAutoImport(Request $request)
    {
        $validated = $request->validate([
            'ultra_category_code' => 'required|string|max:64',
            'auto_import' => 'required|boolean',
        ]);

        DB::table('ultra_b2b_category_mappings')
            ->where('ultra_category_code', $validated['ultra_category_code'])
            ->update([
                'auto_import' => $validated['auto_import'] ? 1 : 0,
                'updated_at' => now(),
            ]);

        return response()->json(['ok' => true]);
    }

    public function apiSaveSettings(Request $request)
    {
        $saved = $this->ultra->saveAutomationSettings($request->all());
        return response()->json(['ok' => true, 'settings' => $saved]);
    }

    public function apiRunAutoImport(Request $request)
    {
        @set_time_limit(600);
        try {
            $onlyCode = $request->filled('ultra_category_code') ? trim((string) $request->input('ultra_category_code')) : null;
            $report = $this->ultra->runAutoImportMappedCategories('manual', $onlyCode);

            return response()->json([
                'ok' => true,
                'report' => $report,
                'status' => $this->ultra->getStatusInfo(),
                'logs' => $this->ultra->getRecentLogs(20),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function apiSync(Request $request)
    {
        @set_time_limit(300);
        try {
            $report = $this->ultra->syncCatalogAndStock([
                'full_sync' => $request->boolean('full_sync', false),
                'trigger' => 'manual',
            ]);

            return response()->json([
                'ok' => true,
                'report' => $report,
                'status' => $this->ultra->getStatusInfo(),
                'logs' => $this->ultra->getRecentLogs(20),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function apiLogDetails(int $id)
    {
        $log = $this->ultra->getLogDetails($id);
        if (!$log) {
            return response()->json(['ok' => false, 'message' => 'Logul nu a fost găsit.'], 404);
        }
        return response()->json(['ok' => true, 'log' => $log]);
    }

    public function apiClearLogs()
    {
        $deleted = $this->ultra->clearLogs();
        return response()->json(['ok' => true, 'deleted' => $deleted]);
    }

    public function apiRefreshCache(Request $request)
    {
        $this->ultra->clearCache($request->boolean('include_tokens', false));
        return response()->json([
            'ok' => true,
            'status' => $this->ultra->getStatusInfo(),
        ]);
    }
}
