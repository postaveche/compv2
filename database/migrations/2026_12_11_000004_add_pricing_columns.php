<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPricingColumns extends Migration
{
    public function up()
    {
        if (Schema::hasTable('product')) {
            Schema::table('product', function (Blueprint $table) {
                if (!Schema::hasColumn('product', 'b2b_price')) {
                    $table->decimal('b2b_price', 10, 2)->nullable()->after('price');
                }
                if (!Schema::hasColumn('product', 'b2b_dprice1')) {
                    $table->decimal('b2b_dprice1', 10, 2)->nullable()->after('b2b_price');
                }
                if (!Schema::hasColumn('product', 'b2b_price1')) {
                    $table->decimal('b2b_price1', 10, 2)->nullable()->after('b2b_dprice1');
                }
                if (!Schema::hasColumn('product', 'b2b_onlineprice')) {
                    $table->decimal('b2b_onlineprice', 10, 2)->nullable()->after('b2b_price1');
                }
                if (!Schema::hasColumn('product', 'b2b_promoprice')) {
                    $table->decimal('b2b_promoprice', 10, 2)->nullable()->after('b2b_onlineprice');
                }
                if (!Schema::hasColumn('product', 'b2b_promoprice_currency')) {
                    $table->string('b2b_promoprice_currency', 10)->nullable()->after('b2b_promoprice');
                }
            });
        }

        if (Schema::hasTable('category')) {
            Schema::table('category', function (Blueprint $table) {
                if (!Schema::hasColumn('category', 'price_percent')) {
                    $table->decimal('price_percent', 6, 2)->nullable()->after('active');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('product')) {
            Schema::table('product', function (Blueprint $table) {
                foreach (['b2b_promoprice_currency', 'b2b_promoprice', 'b2b_onlineprice', 'b2b_price1', 'b2b_dprice1', 'b2b_price'] as $col) {
                    if (Schema::hasColumn('product', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('category')) {
            Schema::table('category', function (Blueprint $table) {
                if (Schema::hasColumn('category', 'price_percent')) {
                    $table->dropColumn('price_percent');
                }
            });
        }
    }
}
