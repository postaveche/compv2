<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    public static function index()
    {
        $category = Category::where('subcat', '0')->get();
        $subcategory = Category::where('subcat', '<>', '0')->orderBy('name')->get();
        return view('block.top_menu', [
            'category' => $category,
            'subcategory' => $subcategory
        ]);
    }

    public static function show_all()
    {
        $category = Category::all();
        return view('admin.block.select_category', [
            'category' => $category
        ]);
    }

//    public function show($locale, $category)
//    {
//        $catinfo = Category::with('subcategory')->where('slug', $category)->first();
//        $products = Product::where([['category_id', $catinfo['id']], ['active', '1']])->orderby('price')->paginate(20);
//        if (!isset($catinfo)) {
//            return response(view('errors.404'), 404);
//        }
//        if (isset($catinfo->subcategory) and $catinfo['subcat'] == 0) {
//            if($locale == 'ru' ){
//                $title = $catinfo['title_ru'];
//                $description = $catinfo['description_ru'];
//                $key = $catinfo['keywords_ru'];
//                $full_desc = $catinfo['full_desc_ru'];
//            } else {
//                $title = $catinfo['title_ro'];
//                $description = $catinfo['description'];
//                $key = $catinfo['keywords'];
//                $full_desc = $catinfo['full_desc_ro'];
//            }
//            $subcategory_id = Category::where('subcat', $catinfo['id'])->get();
//            //dd($subcategory_id);
//            foreach ($subcategory_id as $id) {
//                $category_id[] = $id->id;
//            }
//            $products = Product::whereIn('category_id', $category_id)->orderBy('price')->paginate(20);
//            //dd($products);
//        } else {
//            if($locale == 'ru' ) {
//                $title = $catinfo->title_ru;
//                $description = $catinfo->description_ru;
//                $key = $catinfo->keywords_ru;
//                $full_desc = $catinfo->full_desc_ru;
//                } else {
//                $title = $catinfo->title_ro;
//                $description = $catinfo->description;
//                $key = $catinfo->keywords;
//                $full_desc = $catinfo->full_desc_ro;
//            }
//        }
//
//        $page = request()->get('page', 1);
//        if ($page > 1) {
//            $title .= " - " . __('pagination.page') . " $page";
//            $description .= " - " . __('pagination.page_desc') . " $page";
//        }
//
//        return view('pages.category', [
//            'cat' => $catinfo,
//            'subcateg' => $catinfo->subcategory(),
//            'title' => $title,
//            'description' => $description,
//            'keywords' => $key,
//            'products' => $products,
//            'full_desc' => $full_desc
//        ]);
//    }

    public function show($locale, $category)
    {
        $catinfo = Category::where('slug', $category)->first();

        if (!$catinfo) {
            return response(view('errors.404'), 404);
        }

        // SEO
        if ($locale === 'ru') {
            $title = $catinfo->title_ru ?? '';
            $description = $catinfo->description_ru ?? '';
            $key = $catinfo->keywords_ru ?? '';
            $full_desc = $catinfo->full_desc_ru ?? '';
        } else {
            $title = $catinfo->title_ro ?? '';
            $description = $catinfo->description ?? '';
            $key = $catinfo->keywords ?? '';
            $full_desc = $catinfo->full_desc_ro ?? '';
        }

        // Colectăm toate ID-urile subcategoriilor recursiv
        $categoryIds = collect([$catinfo->id]);
        $this->collectChildIds($catinfo->id, $categoryIds);
        $catIdArray = $categoryIds->all();

        $request = request();
        $filterService = new \App\Services\ProductFilterService();

        $productsQuery = Product::query()->whereIn('category_id', $catIdArray);
        $activeFilters = $filterService->applyFilters($productsQuery, $request);

        $products = $productsQuery->paginate(20)->appends($request->except('ajax'));
        $availableFilters = $filterService->getAvailableFilters($catIdArray, $locale);

        if ($request->ajax() || $request->boolean('ajax')) {
            $gridHtml = view('block.category_products_grid', [
                'products' => $products,
                'activeFilters' => $activeFilters,
            ])->render();

            return response()->json([
                'ok' => true,
                'total' => $products->total(),
                'html' => $gridHtml,
            ]);
        }

        // SEO page
        $page = (int) $request->get('page', 1);
        if ($page > 1) {
            $title .= " - " . __('pagination.page') . " $page";
            $description .= " - " . __('pagination.page_desc') . " $page";
        }

        return view('pages.category', [
            'cat' => $catinfo,
            'subcateg' => Category::where('subcat', $catinfo->id)->orderBy('name')->get(),
            'title' => $title,
            'description' => $description,
            'keywords' => $key,
            'products' => $products,
            'full_desc' => $full_desc,
            'availableFilters' => $availableFilters,
            'activeFilters' => $activeFilters,
        ]);
    }

    public function all_category()
    {

    }

    private function collectChildIds($parentId, &$ids)
    {
        $children = Category::where('subcat', $parentId)->pluck('id');
        foreach ($children as $childId) {
            $ids->push($childId);
            $this->collectChildIds($childId, $ids);
        }
    }

    public static function produs_thumb($id)
    {
        $produs = Product::where('id', $id)->first();
        if (!$produs || empty($produs->img)) {
            return null;
        }
        $produs_img = json_decode($produs->img, true);
        if (!is_array($produs_img) || empty($produs_img[0])) {
            return null;
        }
        return $produs_img[0];
    }

    public static function product_img_url(?string $filename, string $prodSuffix = '@300'): string
    {
        if (!$filename) {
            return '/logo.png';
        }
        $url = \Illuminate\Support\Facades\Storage::url('public/products/' . $filename);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (config('app.env') === 'production' && $ext !== 'webp' && $prodSuffix !== '') {
            return $url . $prodSuffix;
        }
        return $url;
    }

//    public static function category_price($price_usd)
//    {
//        $curs = DB::table('curses')->latest()->first();
//        $site_settings = DB::table('settings')->latest()->first();
//        $proc = $site_settings->price_procent + 100;
//        $price_mdl = $price_usd * $curs->usd_sell;
//        $price_mdl = ($price_mdl / 100) * $proc;
//        $price_mdl = ceil($price_mdl);
//        return $price_mdl;
//    }

    public static function category_price($price_usd)
    {
        $curs = DB::table('curses')->latest()->first();
        $site_settings = DB::table('settings')->latest()->first();

        if (!$curs || !$site_settings) {
            return null;
        }

        // alegem procentul
        $percent = $price_usd < 100 ? 20 : $site_settings->price_procent;

        $markup = 1 + ($percent / 100);

        $price_mdl = $price_usd * $curs->usd_sell * $markup;

        return ceil($price_mdl);
    }
}
