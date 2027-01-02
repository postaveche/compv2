<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class AdminProductController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index()
    {
        $produse = Product::orderby('id', 'DESC')->paginate(25);
        
        // Obținem cursul valutar și settings pentru calculul prețurilor
        $curs = DB::table('curses')->latest()->first();
        $site_settings = DB::table('settings')->latest()->first();
        $supplierCounts = Product::getSupplierCounts();
        
        return view('admin.products.index', [
            'produse' => $produse,
            'curs' => $curs,
            'site_settings' => $site_settings,
            'supplierCounts' => $supplierCounts,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        $category = Category::where('active', 1)->orderBy('name')->get();
        return view('admin.products.create', [
            'category' => $category
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {
        //dd($request);
        $last_id = Product::latest()->first()->id;
        $next_id = $last_id + 1;
        $product = new Product();
        $product->name = $request->name;
        $product->description = $request->description;
        $product->keywords = $request->keywords;
        if ($request->slug == null) {
            $product->slug = $next_id.'-'.Str::slug($request->name);
        } else {
            $product->slug = $next_id.'-'.$request->slug;
        }
        $product->sku = $request->sku;
        $data = [];
        if ($request->hasFile('uploadimg')){
            $i = 1;
            foreach ($request->file('uploadimg') as $file){
                $name = $product->slug.'_'.$i.'.'.$file->extension();
                $file->storeAs('public/products/', $name);
                $i = $i + 1;
                $data[] = $name;
            }
        }
        $product->img = json_encode($data);
        $product->img_qty = count($data);
        $product->text = $request->text;

        $priceRaw = str_replace(',', '.', trim((string) $request->input('price', '')));
        $product->price = ($priceRaw !== '' && is_numeric($priceRaw)) ? (float) $priceRaw : 0;

        $onlineRaw = str_replace(',', '.', trim((string) $request->input('b2b_onlineprice', '')));
        $product->b2b_onlineprice = ($onlineRaw !== '' && is_numeric($onlineRaw) && (float) $onlineRaw > 0) ? (float) $onlineRaw : null;

        $specialRaw = str_replace(',', '.', trim((string) $request->input('specialprice', '')));
        $product->special_price = ($specialRaw !== '' && is_numeric($specialRaw) && (float) $specialRaw > 0) ? (float) $specialRaw : null;
        $product->category_id = $request->category_id;
        $supplierVal = strtolower(trim((string) $request->input('supplier', '')));
        if ($supplierVal !== '') {
            $product->supplier = mb_substr($supplierVal, 0, 50);
        }
        if ($request->has('supplier_url')) {
            $supplierUrlVal = trim((string) $request->input('supplier_url', ''));
            $product->supplier_url = $supplierUrlVal !== '' ? mb_substr($supplierUrlVal, 0, 500) : null;
        }
        $product->user_id = $request->user_id;
        $product->active = $request->active;
        //dd($product);
        $product->save();
        return redirect()->route('products.index')->with('success', 'Produsul a fost adaugat cu succes!!!');

    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return Response
     */
    public function edit($id)
    {
        $product = Product::find($id);
        if (!$product) {
            return redirect()->route('products.index')->with('danger', 'Produsul #' . $id . ' nu există în baza de date.');
        }
        $category = Category::where('active', 1)->orderBy('name')->get();
        $currentInactiveCategory = null;
        if ($product->category_id && !$category->contains('id', $product->category_id)) {
            $currentInactiveCategory = Category::find($product->category_id);
        }
        return view('admin.products.edit', [
            'produs' => $product,
            'category' => $category,
            'currentInactiveCategory' => $currentInactiveCategory,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $product->name = $request->name;
        $product->name_ro = $request->name_ro;
        $product->name_ru = $request->name_ru;
        $product->description = $request->description;
        $product->description_ru = $request->description_ru;
        $product->keywords = $request->keywords;
        $product->sku = $request->sku;
        $product->text = $request->text;
        $product->text_ru = $request->text_ru;

        $priceRaw = str_replace(',', '.', trim((string) $request->input('price', '')));
        $product->price = ($priceRaw !== '' && is_numeric($priceRaw)) ? (float) $priceRaw : 0;

        if ($request->has('b2b_onlineprice')) {
            $onlineRaw = str_replace(',', '.', trim((string) $request->input('b2b_onlineprice', '')));
            $product->b2b_onlineprice = ($onlineRaw !== '' && is_numeric($onlineRaw) && (float) $onlineRaw > 0) ? (float) $onlineRaw : null;
        }

        $specialRaw = str_replace(',', '.', trim((string) $request->input('specialprice', '')));
        $product->special_price = ($specialRaw !== '' && is_numeric($specialRaw) && (float) $specialRaw > 0) ? (float) $specialRaw : null;
        $product->category_id = $request->category_id;
        $supplierVal = strtolower(trim((string) $request->input('supplier', '')));
        if ($supplierVal !== '') {
            $product->supplier = mb_substr($supplierVal, 0, 50);
        }
        if ($request->has('supplier_url')) {
            $supplierUrlVal = trim((string) $request->input('supplier_url', ''));
            $product->supplier_url = $supplierUrlVal !== '' ? mb_substr($supplierUrlVal, 0, 500) : null;
        }
        $product->user_id = $request->user_id;
        $product->active = $request->active;

        // Gestionare imagini: păstrare / ștergere / încărcare imagini noi
        $currentImages = json_decode($product->img, true);
        if (!is_array($currentImages)) {
            $currentImages = [];
        }

        $deleteImages = $request->input('delete_images', []);
        if (is_array($deleteImages) && !empty($deleteImages)) {
            foreach ($deleteImages as $imgToDelete) {
                $safeName = basename((string) $imgToDelete);
                $imagePath = storage_path('app/public/products/' . $safeName);
                if (file_exists($imagePath)) {
                    @unlink($imagePath);
                }
                $currentImages = array_values(array_filter($currentImages, fn ($img) => $img !== $safeName));
            }
        }

        if ($request->hasFile('uploadimg')) {
            if ($request->boolean('replace_images')) {
                foreach ($currentImages as $oldImg) {
                    $oldPath = storage_path('app/public/products/' . basename((string) $oldImg));
                    if (file_exists($oldPath)) {
                        @unlink($oldPath);
                    }
                }
                $currentImages = [];
            }

            $files = $request->file('uploadimg');
            if (!is_array($files)) {
                $files = [$files];
            }

            $ts = time();
            $idx = 1;
            foreach ($files as $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
                $filename = 'prod_' . $product->id . '_' . $ts . '_' . $idx . '.' . $ext;
                $file->storeAs('public/products', $filename);
                $currentImages[] = $filename;
                $idx++;
            }
        }

        $product->img = json_encode(array_values($currentImages));
        $product->img_qty = count($currentImages);
        $product->save();

        return redirect()->route('products.index')->with('success', 'Produsul a fost editat cu succes!!!');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        
        // Șterge imaginile asociate cu produsul
        if ($product->img) {
            $images = json_decode($product->img, true);
            
            if (is_array($images)) {
                foreach ($images as $image) {
                    $imagePath = storage_path('app/public/products/' . $image);
                    if (file_exists($imagePath)) {
                        unlink($imagePath);
                    }
                }
            }
        }
        
        // Șterge produsul din baza de date
        $product->delete();
        
        return redirect()->route('products.index')->with('success', 'Produsul și imaginile asociate au fost șterse cu succes!');
    }

    /**
     * Service page - operatii pe categorii
     */
    public function servicePage()
    {
        $categories = Category::where('active', 1)->orderBy('name')->get();
        $productStats = Product::selectRaw('category_id, COUNT(*) as total, SUM(CASE WHEN active = 1 THEN 1 ELSE 0 END) as active_cnt, SUM(CASE WHEN active = 0 THEN 1 ELSE 0 END) as inactive_cnt')
            ->groupBy('category_id')
            ->get()
            ->keyBy('category_id');
        $suppliers = Product::getSupplierOptions();

        return view('admin.products.service', compact('categories', 'productStats', 'suppliers'));
    }

    public function moveByCategory(Request $request)
    {
        $validated = $request->validate([
            'from_category_id' => 'required|integer|exists:category,id',
            'to_category_id' => 'required|integer|exists:category,id|different:from_category_id',
            'include_subcategories' => 'nullable|boolean',
            'supplier' => 'nullable|string|max:50',
            'status_filter' => 'nullable|in:all,1,0',
            'update_b2b_mappings' => 'nullable|boolean',
        ]);

        $fromId = (int) $validated['from_category_id'];
        $toId = (int) $validated['to_category_id'];
        $includeSubs = $request->boolean('include_subcategories', false);

        $sourceIds = collect([$fromId]);
        if ($includeSubs) {
            $this->collectChildCategoryIds($fromId, $sourceIds);
        }
        $sourceIdArr = $sourceIds->unique()->reject(fn ($id) => (int) $id === $toId)->values()->all();

        if (empty($sourceIdArr)) {
            return redirect()->route('products.service')->with('danger', 'Categoria sursă și cea destinație nu pot fi identice.');
        }

        $query = Product::whereIn('category_id', $sourceIdArr);

        $supplier = strtolower(trim((string) ($validated['supplier'] ?? '')));
        if ($supplier !== '') {
            if ($supplier === 'manual') {
                $query->where(function ($q) {
                    $q->where('supplier', 'manual')->orWhereNull('supplier')->orWhere('supplier', '');
                });
            } else {
                $query->where('supplier', $supplier);
            }
        }

        $statusFilter = (string) ($validated['status_filter'] ?? 'all');
        if ($statusFilter === '1' || $statusFilter === '0') {
            $query->where('active', (int) $statusFilter);
        }

        $movedCount = $query->update(['category_id' => $toId]);

        $mappingsMoved = 0;
        if ($request->boolean('update_b2b_mappings', false)) {
            if (\Illuminate\Support\Facades\Schema::hasTable('b2b_v2_folder_mappings')) {
                $mappingsMoved += DB::table('b2b_v2_folder_mappings')
                    ->whereIn('category_id', $sourceIdArr)
                    ->update(['category_id' => $toId, 'updated_at' => now()]);
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('ultra_b2b_category_mappings')) {
                $mappingsMoved += DB::table('ultra_b2b_category_mappings')
                    ->whereIn('category_id', $sourceIdArr)
                    ->update(['category_id' => $toId, 'updated_at' => now()]);
            }
        }

        $fromCat = Category::find($fromId);
        $toCat = Category::find($toId);
        $msg = sprintf(
            'Au fost mutate %d produse din „%s”%s în „%s”.',
            $movedCount,
            $fromCat ? $fromCat->name : ('#' . $fromId),
            $includeSubs ? ' (+ subcategorii)' : '',
            $toCat ? $toCat->name : ('#' . $toId)
        );
        if ($mappingsMoved > 0) {
            $msg .= " Au fost actualizate și {$mappingsMoved} mapări B2B.";
        }

        return redirect()->route('products.service')->with('success', $msg);
    }

    public function deactivateByCategory(Request $request)
    {
        $request->validate(['category_id' => 'required']);
        $categoryId = $request->category_id;
        
        $count = Product::where('category_id', $categoryId)->where('active', 1)->count();
        Product::where('category_id', $categoryId)->update(['active' => 0]);
        
        $category = Category::find($categoryId);
        return redirect()->route('products.service')
            ->with('success', "Au fost dezactivate {$count} produse din categoria \"{$category->name}\".");
    }

    public function activateByCategory(Request $request)
    {
        $request->validate(['category_id' => 'required']);
        $categoryId = $request->category_id;
        
        $count = Product::where('category_id', $categoryId)->where('active', 0)->count();
        Product::where('category_id', $categoryId)->update(['active' => 1]);
        
        $category = Category::find($categoryId);
        return redirect()->route('products.service')
            ->with('success', "Au fost activate {$count} produse din categoria \"{$category->name}\".");
    }

    private function collectChildCategoryIds($parentId, &$ids)
    {
        $children = Category::where('subcat', $parentId)->pluck('id');
        foreach ($children as $childId) {
            $ids->push($childId);
            $this->collectChildCategoryIds($childId, $ids);
        }
    }

    /**
     * Update multiple products status
     *
     * @param Request $request
     * @return Response
     */
    public function bulkUpdate(Request $request)
    {
        $rules = [
            'bulk_action' => 'required|in:activate,deactivate,change_category',
            'selected_products' => 'required|array|min:1',
            'selected_products.*' => 'exists:product,id',
        ];
        if ($request->bulk_action === 'change_category') {
            $rules['category_id'] = 'required|exists:category,id';
        }
        $request->validate($rules);

        $productIds = $request->selected_products;
        $action = $request->bulk_action;
        
        $updatedCount = 0;
        $successMessage = '';
        
        switch ($action) {
            case 'activate':
                $updatedCount = Product::whereIn('id', $productIds)->update(['active' => 1]);
                $successMessage = "Au fost activate {$updatedCount} produse cu succes!";
                break;
                
            case 'deactivate':
                $updatedCount = Product::whereIn('id', $productIds)->update(['active' => 0]);
                $successMessage = "Au fost dezactivate {$updatedCount} produse cu succes!";
                break;
                
            case 'change_category':
                $categoryId = $request->category_id;
                $category = Category::findOrFail($categoryId);
                $updatedCount = Product::whereIn('id', $productIds)->update(['category_id' => $categoryId]);
                $successMessage = "Au fost mutate {$updatedCount} produse în categoria \"{$category->name}\" cu succes!";
                break;
        }
        
        return redirect()->back()->with('success', $successMessage);
    }
}
