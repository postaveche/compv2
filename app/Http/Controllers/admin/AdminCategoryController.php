<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminCategoryController extends Controller
{
    public function index()
    {
        $allCategories = Category::orderBy('name')->get();

        $productCounts = Product::selectRaw('category_id, COUNT(*) as total, SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as active_count')
            ->groupBy('category_id')
            ->get()
            ->keyBy('category_id');

        $b2bMappings = collect();
        if (Schema::hasTable('b2b_v2_folder_mappings')) {
            $b2bMappings = DB::table('b2b_v2_folder_mappings')
                ->orderBy('b2b_folder_name')
                ->get()
                ->groupBy('category_id');
        }

        $sorted = collect();
        $visited = [];
        $this->buildCategoryTree($allCategories, '0', 0, $sorted, $visited);

        // Include any orphan categories safely instead of silently hiding them
        foreach ($allCategories as $cat) {
            if (!isset($visited[$cat->id])) {
                $cat->_level = 0;
                $cat->_orphan = true;
                $sorted->push($cat);
            }
        }

        foreach ($sorted as $cat) {
            $cnt = $productCounts->get($cat->id);
            $cat->_products_total = $cnt ? (int) $cnt->total : 0;
            $cat->_products_active = $cnt ? (int) $cnt->active_count : 0;
            $cat->_b2b_mappings = $b2bMappings->get($cat->id, collect());
            $cat->_price_info = PricingService::getEffectiveCategoryPercentInfo((int) $cat->id);
        }

        $stats = [
            'total' => $allCategories->count(),
            'roots' => $allCategories->filter(fn ($c) => (string) $c->subcat === '0' || $c->subcat === null)->count(),
            'active' => $allCategories->where('active', 1)->count(),
            'inactive' => $allCategories->where('active', '!=', 1)->count(),
            'mapped_b2b' => $b2bMappings->keys()->count(),
        ];

        return view('admin.category.index', [
            'categories' => $sorted,
            'stats' => $stats,
        ]);
    }

    private function buildCategoryTree($all, $parentId, $level, &$sorted, array &$visited)
    {
        $children = $all->filter(fn ($c) => (string) $c->subcat === (string) $parentId)->sortBy('name');
        foreach ($children as $cat) {
            if (isset($visited[$cat->id])) {
                continue;
            }
            $visited[$cat->id] = true;
            $cat->_level = $level;
            $cat->_orphan = false;
            $sorted->push($cat);
            $this->buildCategoryTree($all, (string) $cat->id, $level + 1, $sorted, $visited);
        }
    }

    private function collectDescendantIds($all, int $parentId, array &$ids = []): array
    {
        foreach ($all as $cat) {
            if ((string) $cat->subcat === (string) $parentId && !in_array((int) $cat->id, $ids, true)) {
                $ids[] = (int) $cat->id;
                $this->collectDescendantIds($all, (int) $cat->id, $ids);
            }
        }
        return $ids;
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        return view('admin.category.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $slugInput = trim((string) $request->input('slug', ''));
        if ($slugInput === '') {
            $slugInput = Str::slug((string) $request->input('name', ''));
            $request->merge(['slug' => $slugInput]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_ru' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:category,slug',
            'title_ro' => 'nullable|string|max:500',
            'title_ru' => 'nullable|string|max:500',
            'description' => 'required|string|max:255',
            'description_ru' => 'required|string|max:255',
            'keywords' => 'required|string|max:255',
            'keywords_ru' => 'required|string|max:255',
            'full_desc_ro' => 'nullable|string',
            'full_desc_ru' => 'nullable|string',
            'subcat' => 'required|string|max:10',
            'active' => 'nullable|boolean',
            'price_percent' => 'nullable|numeric|min:0|max:500',
            'b2b_code' => 'nullable|integer|min:1',
        ]);

        $subcat = (string) $validated['subcat'];
        if ($subcat !== '0' && !Category::where('id', $subcat)->exists()) {
            return back()->withInput()->withErrors(['subcat' => 'Categoria părinte selectată nu există.']);
        }

        $category = new Category();
        $category->name = $validated['name'];
        $category->name_ru = $validated['name_ru'];
        $category->title_ro = $validated['title_ro'] ?? null;
        $category->title_ru = $validated['title_ru'] ?? null;
        $category->slug = $validated['slug'];
        $category->description = $validated['description'];
        $category->description_ru = $validated['description_ru'];
        $category->keywords = $validated['keywords'];
        $category->keywords_ru = $validated['keywords_ru'];
        $category->full_desc_ro = $validated['full_desc_ro'] ?? null;
        $category->full_desc_ru = $validated['full_desc_ru'] ?? null;
        $category->subcat = $subcat;
        $category->active = $request->boolean('active', true) ? 1 : 0;
        $category->price_percent = ($request->filled('price_percent'))
            ? round((float) $validated['price_percent'], 2)
            : null;
        $category->b2b_code = $validated['b2b_code'] ?? null;
        $category->save();
        PricingService::clearCache();

        return redirect()->route('category.index')->with('success', 'Categoria a fost adăugată cu succes!');
    }

    public function show($id)
    {
        return redirect()->route('category.edit', $id);
    }

    public function edit($id)
    {
        $cat = Category::findOrFail($id);
        $all = Category::orderBy('name')->get();

        // Exclude self AND all descendants to prevent circular hierarchy
        $excludedIds = $this->collectDescendantIds($all, (int) $cat->id);
        $excludedIds[] = (int) $cat->id;

        $categories = $all->reject(fn ($c) => in_array((int) $c->id, $excludedIds, true))->values();

        $b2bMappings = Schema::hasTable('b2b_v2_folder_mappings')
            ? DB::table('b2b_v2_folder_mappings')->where('category_id', $cat->id)->orderBy('b2b_folder_name')->get()
            : collect();

        $productsCount = Product::where('category_id', $cat->id)->count();
        $effectivePriceInfo = PricingService::getEffectiveCategoryPercentInfo((int) $cat->id);
        $parentPriceInfo = ((int) $cat->subcat > 0)
            ? PricingService::getEffectiveCategoryPercentInfo((int) $cat->subcat)
            : ['percent' => null, 'inherited' => false, 'source_category_id' => null, 'source_category_name' => null];

        return view('admin.category.edit', compact('cat', 'categories', 'b2bMappings', 'productsCount', 'effectivePriceInfo', 'parentPriceInfo'));
    }

    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_ru' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('category', 'slug')->ignore($category->id)],
            'title_ro' => 'nullable|string|max:500',
            'title_ru' => 'nullable|string|max:500',
            'description' => 'required|string|max:255',
            'description_ru' => 'required|string|max:255',
            'keywords' => 'required|string|max:255',
            'keywords_ru' => 'required|string|max:255',
            'full_desc_ro' => 'nullable|string',
            'full_desc_ru' => 'nullable|string',
            'subcat' => 'required|string|max:10',
            'active' => 'nullable|boolean',
            'price_percent' => 'nullable|numeric|min:0|max:500',
            'b2b_code' => 'nullable|integer|min:1',
        ]);

        $subcat = (string) $validated['subcat'];
        if ($subcat !== '0') {
            $all = Category::all(['id', 'subcat']);
            $forbiddenIds = $this->collectDescendantIds($all, (int) $category->id);
            $forbiddenIds[] = (int) $category->id;

            if (in_array((int) $subcat, $forbiddenIds, true)) {
                return back()->withInput()->withErrors(['subcat' => 'Nu poți muta o categorie în ea însăși sau într-o subcategorie proprie.']);
            }
            if (!Category::where('id', $subcat)->exists()) {
                return back()->withInput()->withErrors(['subcat' => 'Categoria părinte selectată nu există.']);
            }
        }

        $category->name = $validated['name'];
        $category->name_ru = $validated['name_ru'];
        if (!empty($validated['slug'])) {
            $category->slug = $validated['slug'];
        }
        $category->title_ro = $validated['title_ro'] ?? null;
        $category->title_ru = $validated['title_ru'] ?? null;
        $category->description = $validated['description'];
        $category->description_ru = $validated['description_ru'];
        $category->keywords = $validated['keywords'];
        $category->keywords_ru = $validated['keywords_ru'];
        $category->full_desc_ro = $validated['full_desc_ro'] ?? null;
        $category->full_desc_ru = $validated['full_desc_ru'] ?? null;
        $category->subcat = $subcat;
        $category->active = $request->boolean('active') ? 1 : 0;
        $category->price_percent = ($request->filled('price_percent'))
            ? round((float) $validated['price_percent'], 2)
            : null;
        $category->b2b_code = $validated['b2b_code'] ?? null;
        $category->save();
        PricingService::clearCache();

        return redirect()->route('category.index')->with('success', 'Categoria a fost modificată cu succes!');
    }

    public function destroy($id)
    {
        $cat = Category::find($id);
        if ($cat === null) {
            return redirect()->back()->with('danger', 'Această categorie nu există!');
        }

        $childrenCount = Category::where('subcat', (string) $cat->id)->count();
        if ($childrenCount > 0) {
            return redirect()->back()->with('danger', "Nu poți șterge categoria „{$cat->name}” deoarece conține {$childrenCount} subcategorii. Mută sau șterge subcategoriile mai întâi.");
        }

        $productsCount = Product::where('category_id', $cat->id)->count();
        if ($productsCount > 0) {
            return redirect()->back()->with('danger', "Nu poți șterge categoria „{$cat->name}” deoarece conține {$productsCount} produse. Mută produsele în altă categorie mai întâi.");
        }

        if (Schema::hasTable('b2b_v2_folder_mappings')) {
            DB::table('b2b_v2_folder_mappings')->where('category_id', $cat->id)->delete();
        }

        $cat->delete();
        PricingService::clearCache();
        return redirect()->back()->with('success', 'Categoria a fost ștearsă cu succes!');
    }
}
