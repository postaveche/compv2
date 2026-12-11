<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateB2bV2Tables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('b2b_v2_folder_mappings')) {
            Schema::create('b2b_v2_folder_mappings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('b2b_folder_code')->unique();
                $table->string('b2b_folder_name', 255)->nullable();
                $table->unsignedBigInteger('category_id');
                $table->timestamp('last_imported_at')->nullable();
                $table->timestamps();

                $table->index('category_id');
            });
        }

        if (!Schema::hasTable('b2b_v2_sync_state')) {
            Schema::create('b2b_v2_sync_state', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('b2b_v2_folder_mappings');
        Schema::dropIfExists('b2b_v2_sync_state');
    }
}
