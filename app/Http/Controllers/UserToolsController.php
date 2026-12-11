<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class UserToolsController extends Controller
{
    public const COOKIE_WISHLIST = 'comp_wishlist';
    public const COOKIE_COMPARE = 'comp_compare';
    private const COOKIE_MINUTES = 43200; // 30 days
    private const MAX_WISHLIST = 50;
    private const MAX_COMPARE = 4;

    public static function getIds(string $cookieName): array
    {
        $raw = request()->cookie($cookieName);
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('intval', $decoded), fn ($id) => $id > 0)));
    }

    public function toggleWishlist(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:product,id',
        ]);
        $id = (int) $validated['id'];
        $ids = self::getIds(self::COOKIE_WISHLIST);

        if (in_array($id, $ids, true)) {
            $ids = array_values(array_filter($ids, fn ($v) => $v !== $id));
            $active = false;
            $message = __('tools.removed_wishlist');
        } else {
            array_unshift($ids, $id);
            $ids = array_slice($ids, 0, self::MAX_WISHLIST);
            $active = true;
            $message = __('tools.added_wishlist');
        }

        Cookie::queue(self::COOKIE_WISHLIST, json_encode($ids), self::COOKIE_MINUTES, '/', null, false, true, false, 'Lax');

        return response()->json([
            'ok' => true,
            'active' => $active,
            'count' => count($ids),
            'ids' => $ids,
            'message' => $message,
        ]);
    }

    public function toggleCompare(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:product,id',
        ]);
        $id = (int) $validated['id'];
        $ids = self::getIds(self::COOKIE_COMPARE);

        if (in_array($id, $ids, true)) {
            $ids = array_values(array_filter($ids, fn ($v) => $v !== $id));
            $active = false;
            $message = __('tools.removed_compare');
        } else {
            if (count($ids) >= self::MAX_COMPARE) {
                return response()->json([
                    'ok' => false,
                    'full' => true,
                    'active' => false,
                    'count' => count($ids),
                    'ids' => $ids,
                    'message' => __('tools.compare_full'),
                ], 422);
            }
            $ids[] = $id;
            $active = true;
            $message = __('tools.added_compare') . ' (' . count($ids) . '/' . self::MAX_COMPARE . ')';
        }

        Cookie::queue(self::COOKIE_COMPARE, json_encode($ids), self::COOKIE_MINUTES, '/', null, false, true, false, 'Lax');

        return response()->json([
            'ok' => true,
            'active' => $active,
            'count' => count($ids),
            'ids' => $ids,
            'message' => $message,
        ]);
    }

    public function clearWishlist()
    {
        Cookie::queue(Cookie::forget(self::COOKIE_WISHLIST));
        return redirect()->back();
    }

    public function clearCompare()
    {
        Cookie::queue(Cookie::forget(self::COOKIE_COMPARE));
        return redirect()->back();
    }

    public function wishlist($locale)
    {
        $ids = self::getIds(self::COOKIE_WISHLIST);
        $products = collect();
        if (!empty($ids)) {
            $byId = Product::whereIn('id', $ids)->get()->keyBy('id');
            foreach ($ids as $id) {
                if ($byId->has($id)) {
                    $products->push($byId->get($id));
                }
            }
        }

        return view('pages.wishlist', [
            'products' => $products,
            'locale' => $locale,
        ]);
    }

    public function compare($locale)
    {
        $ids = self::getIds(self::COOKIE_COMPARE);
        $products = collect();
        if (!empty($ids)) {
            $byId = Product::whereIn('id', $ids)->get()->keyBy('id');
            foreach ($ids as $id) {
                if ($byId->has($id)) {
                    $products->push($byId->get($id));
                }
            }
        }

        // Build unified specifications matrix across all compared products
        $specOrder = [];
        $productSpecs = [];
        foreach ($products as $p) {
            $productSpecs[$p->id] = [];
            if (empty($p->product_info)) {
                continue;
            }
            $arr = json_decode($p->product_info, true);
            if (!is_array($arr)) {
                continue;
            }
            usort($arr, fn ($a, $b) => ($a['sortOrder'] ?? 9999) <=> ($b['sortOrder'] ?? 9999));
            foreach ($arr as $item) {
                $label = $locale === 'ru'
                    ? trim((string) ($item['propertyNameRus'] ?? $item['propertyNameRom'] ?? ''))
                    : trim((string) ($item['propertyNameRom'] ?? $item['propertyNameRus'] ?? ''));
                $val = $locale === 'ru'
                    ? trim((string) ($item['description'] ?? $item['descriptionRom'] ?? ''))
                    : trim((string) ($item['descriptionRom'] ?? $item['description'] ?? ''));

                if ($label === '' || $val === '') {
                    continue;
                }
                $key = mb_strtolower($label);
                if (!isset($specOrder[$key])) {
                    $specOrder[$key] = $label;
                }
                $productSpecs[$p->id][$key] = $val;
            }
        }

        $rows = [];
        foreach ($specOrder as $key => $label) {
            $vals = [];
            $uniqueNorm = [];
            foreach ($products as $p) {
                $v = $productSpecs[$p->id][$key] ?? '—';
                $vals[$p->id] = $v;
                $uniqueNorm[mb_strtolower(trim($v))] = true;
            }
            $rows[] = [
                'label' => $label,
                'values' => $vals,
                'diff' => count($uniqueNorm) > 1,
            ];
        }

        return view('pages.compare', [
            'products' => $products,
            'specRows' => $rows,
            'locale' => $locale,
        ]);
    }
}
