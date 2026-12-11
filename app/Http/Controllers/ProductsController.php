<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Settings;
use App\Models\Curs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\SearchController;

class ProductsController extends Controller
{
    public function show($locale, $slug)
    {
        $product = Product::where('slug', $slug)->first();
        if (!isset($product)) {
            return response(view('errors.404'), 404);
        }
        $catinfo = Category::with('subcategory')->where('id', $product['category_id'])->first();
        $product_info = json_decode($product->product_info);
        $product_img = json_decode($product['img']);
        $priceData = self::calculatePrice($product->price);

        return view('pages.product', [
            'product' => $product,
            'product_img' => $product_img,
            'cat' => $catinfo,
            'product_info' => $product_info,
            'priceData' => $priceData,
        ]);
    }

//    public static function price($price_usd)
//    {
//        $curs = DB::table('curses')->latest()->first();
//        $site_settings = DB::table('settings')->latest()->first();
//        $proc = $site_settings->price_procent + 100;
//        $price_mdl = $price_usd * $curs->usd_sell;
//        $price_mdl = ($price_mdl / 100) * $proc;
//        $price_eur = $price_mdl / $curs->eur_sell;
//        $price_usd = ceil(($price_usd/100) * $proc);
//        $price_mdl = ceil($price_mdl);
//        $price_eur = ceil($price_eur);
//        return view('block.product_price', [
//            'price_usd' => $price_usd,
//            'price_mdl' => $price_mdl,
//            'price_eur' => $price_eur
//        ]);
//    }

    public static function calculatePrice($baseUsd): array
    {
        $curs = DB::table('curses')->latest()->first();
        $site_settings = DB::table('settings')->latest()->first();

        if (!$curs || !$site_settings || (float)$curs->usd_sell <= 0 || (float)$curs->eur_sell <= 0) {
            return [
                'price_usd' => null,
                'price_mdl' => null,
                'price_eur' => null,
            ];
        }

        $percent = $baseUsd < 100 ? 20 : (float)$site_settings->price_procent;
        $markup = 1 + ($percent / 100);
        $mdl = (float)$baseUsd * (float)$curs->usd_sell * $markup;

        $price_mdl = (int) ceil($mdl);
        $price_usd = (int) ceil($price_mdl / (float)$curs->usd_sell);
        $price_eur = (int) ceil($price_mdl / (float)$curs->eur_sell);

        return [
            'price_usd' => $price_usd,
            'price_mdl' => $price_mdl,
            'price_eur' => $price_eur,
        ];
    }

    public static function price($baseUsd)
    {
        return view('block.product_price', self::calculatePrice($baseUsd));
    }

    public static function recomandat($cat, $excludeId = null)
    {
        $query = Product::where('category_id', $cat)
            ->where('active', 1);

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        $recomandat = $query->inRandomOrder()->limit(4)->get();
        if ($recomandat->isEmpty() && $excludeId !== null) {
            $recomandat = Product::where('category_id', $cat)
                ->where('id', '!=', $excludeId)
                ->inRandomOrder()
                ->limit(4)
                ->get();
        }

        return view('block.product_list', [
            'products' => $recomandat
        ]);
    }

    public function quickOrder(Request $request)
    {
        // Anti-spam 1: Honeypot field (humans never fill this hidden input)
        if (trim((string) $request->input('website', '')) !== '') {
            return response()->json([
                'ok' => true,
                'message' => __('product.order_sent'),
            ]);
        }

        // Anti-spam 2: Minimum human interaction delay (2 seconds from modal open)
        $openedAt = (int) $request->input('form_ts', 0);
        if ($openedAt > 0 && (time() - $openedAt) < 2) {
            return response()->json([
                'ok' => false,
                'message' => __('product.order_error'),
            ], 422);
        }

        $validated = $request->validate([
            'product_id' => 'required|integer|exists:product,id',
            'phone' => ['required', 'string', 'min:6', 'max:30', 'regex:/^[0-9+\-\s\(\)]+$/'],
            'name' => 'nullable|string|max:100',
            'comment' => 'nullable|string|max:400',
            'url' => 'nullable|string|max:500',
        ]);

        // Ensure at least 6 actual digits in phone number
        if (strlen(preg_replace('/\D/', '', $validated['phone'])) < 6) {
            return response()->json([
                'ok' => false,
                'message' => __('product.order_error'),
            ], 422);
        }

        $product = Product::findOrFail($validated['product_id']);
        $priceData = self::calculatePrice($product->price);
        $priceStr = $priceData['price_mdl']
            ? (number_format($priceData['price_mdl'], 0, '.', ' ') . ' MDL')
            : ('$' . $product->price);

        $msg = "🛒 <b>Comandă rapidă Comp.MD</b>\n"
            . "📦 <b>" . e($product->name_ro ?: $product->name) . "</b>\n"
            . "🔖 SKU: <code>" . e($product->sku) . "</code> | ID: #{$product->id}\n"
            . "💰 Preț: <b>{$priceStr}</b>\n"
            . "📞 Telefon: <b>" . e($validated['phone']) . "</b>\n";

        if (!empty($validated['name'])) {
            $msg .= "👤 Client: " . e($validated['name']) . "\n";
        }
        if (!empty($validated['comment'])) {
            $msg .= "💬 Mesaj: " . e($validated['comment']) . "\n";
        }
        if (!empty($validated['url'])) {
            $msg .= "🔗 " . e($validated['url']) . "\n";
        }
        $msg .= "📅 " . now()->format('d.m.Y H:i');

        $sent = false;
        if (class_exists(\App\Services\TelegramService::class)) {
            $sent = \App\Services\TelegramService::send($msg);
        }

        return response()->json([
            'ok' => (bool) $sent,
            'message' => $sent ? __('product.order_sent') : __('product.order_error'),
        ], $sent ? 200 : 500);
    }

    public function search(Request $query)
    {
        $search = $query->input('search');

        $products = Product::query()
            ->where('name', 'LIKE', "%{$search}%")
            ->orWhere('text', 'LIKE', "%{$search}%")
            ->orWhere('sku', 'LIKE', "%{$search}%")
            ->orderBy('price')
            ->get();

        $products_count = count($products);

        $addtodb = (new SearchController)->addsearch($search);

        return view('pages.search', [
            'products' => $products,
            'query' => $search,
            'products_count' => $products_count
        ]);
    }
}
