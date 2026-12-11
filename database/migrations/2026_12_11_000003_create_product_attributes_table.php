<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductAttributesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('product_attributes')) {
            Schema::create('product_attributes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id');
                $table->string('attr_key', 100);
                $table->string('name_ro', 160);
                $table->string('name_ru', 160);
                $table->string('value_ro', 255);
                $table->string('value_ru', 255);
                $table->string('value_norm', 160);
                $table->integer('sort_order')->default(100);

                $table->index('product_id');
                $table->index(['attr_key', 'value_norm'], 'pa_attr_val_idx');
                $table->index(['product_id', 'attr_key'], 'pa_prod_attr_idx');
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('product_attributes');
    }
}
