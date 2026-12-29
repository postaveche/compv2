<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Product extends Model
{
    public $table = 'product';
    use HasFactory;

    public const KNOWN_SUPPLIERS = [
        'accent' => 'Accent B2B',
        'ultra' => 'Ultra B2B',
        'manual' => 'Manual',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function selectCategory()
    {
        return $this->hasMany(Category::class, 'id', 'category_id');
    }

    public function effectiveSupplier(): string
    {
        $val = strtolower(trim((string) ($this->supplier ?? '')));
        if ($val !== '') {
            return $val;
        }
        return (!empty($this->b2b_code) && (int) $this->b2b_code > 0) ? 'accent' : 'manual';
    }

    public static function formatSupplierLabel(string $code): string
    {
        $key = strtolower(trim($code));
        if (isset(self::KNOWN_SUPPLIERS[$key])) {
            return self::KNOWN_SUPPLIERS[$key];
        }
        return $key !== '' ? ucfirst($key) : 'Manual';
    }

    public function supplierLabel(): string
    {
        return self::formatSupplierLabel($this->effectiveSupplier());
    }

    /**
     * All known + custom suppliers currently present in DB, as [code => Label].
     */
    public static function getSupplierOptions(): array
    {
        $options = self::KNOWN_SUPPLIERS;
        if (Schema::hasColumn('product', 'supplier')) {
            $dbSuppliers = DB::table('product')
                ->whereNotNull('supplier')
                ->where('supplier', '!=', '')
                ->distinct()
                ->pluck('supplier');
            foreach ($dbSuppliers as $s) {
                $k = strtolower(trim((string) $s));
                if ($k !== '' && !isset($options[$k])) {
                    $options[$k] = self::formatSupplierLabel($k);
                }
            }
        }
        return $options;
    }

    /**
     * Product counts grouped by supplier for AdminCP quick filter pills.
     */
    public static function getSupplierCounts(): array
    {
        $all = self::count();
        $counts = [];
        foreach (self::KNOWN_SUPPLIERS as $k => $label) {
            $counts[$k] = ['code' => $k, 'label' => $label, 'count' => 0];
        }

        if (Schema::hasColumn('product', 'supplier')) {
            $rows = DB::table('product')
                ->selectRaw("LOWER(COALESCE(NULLIF(TRIM(supplier), ''), 'manual')) as sup, COUNT(*) as cnt")
                ->groupBy('sup')
                ->get();
            foreach ($rows as $r) {
                $k = (string) $r->sup;
                if (!isset($counts[$k])) {
                    $counts[$k] = ['code' => $k, 'label' => self::formatSupplierLabel($k), 'count' => 0];
                }
                $counts[$k]['count'] = (int) $r->cnt;
            }
        } else {
            $b2b = self::whereNotNull('b2b_code')->where('b2b_code', '>', 0)->count();
            $counts['accent']['count'] = $b2b;
            $counts['manual']['count'] = max(0, $all - $b2b);
        }

        return [
            'all' => $all,
            'items' => $counts,
        ];
    }
}
