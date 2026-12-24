<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSupplierToProductTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('product')) {
            Schema::table('product', function (Blueprint $table) {
                if (!Schema::hasColumn('product', 'supplier')) {
                    $table->string('supplier', 50)->default('manual')->index()->after('b2b_code');
                }
                if (!Schema::hasColumn('product', 'supplier_url')) {
                    $table->string('supplier_url', 500)->nullable()->after('supplier');
                }
            });

            // Backfill existing products automatically
            DB::table('product')
                ->whereNotNull('b2b_code')
                ->where('b2b_code', '>', 0)
                ->update(['supplier' => 'accent']);

            DB::table('product')
                ->where(function ($q) {
                    $q->whereNull('supplier')->orWhere('supplier', '');
                })
                ->update(['supplier' => 'manual']);
        }
    }

    public function down()
    {
        if (Schema::hasTable('product')) {
            Schema::table('product', function (Blueprint $table) {
                if (Schema::hasColumn('product', 'supplier_url')) {
                    $table->dropColumn('supplier_url');
                }
                if (Schema::hasColumn('product', 'supplier')) {
                    $table->dropColumn('supplier');
                }
            });
        }
    }
}
