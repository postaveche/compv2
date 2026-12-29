<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WidenProductImgColumn extends Migration
{
    public function up()
    {
        if (Schema::hasTable('product') && Schema::hasColumn('product', 'img')) {
            DB::statement('ALTER TABLE `product` MODIFY `img` TEXT NULL');
        }
    }

    public function down()
    {
        // Keep TEXT to avoid truncating multi-image JSON arrays on rollback
    }
}
