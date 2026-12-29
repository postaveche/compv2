<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUltraB2bTables extends Migration
{
    public function up()
    {
        if (Schema::hasTable('product')) {
            Schema::table('product', function (Blueprint $table) {
                if (!Schema::hasColumn('product', 'ultra_code')) {
                    $table->string('ultra_code', 64)->nullable()->index()->after('b2b_code');
                }
                if (!Schema::hasColumn('product', 'ultra_uuid')) {
                    $table->string('ultra_uuid', 64)->nullable()->index()->after('ultra_code');
                }
            });
        }

        if (!Schema::hasTable('ultra_b2b_category_mappings')) {
            Schema::create('ultra_b2b_category_mappings', function (Blueprint $table) {
                $table->id();
                $table->string('ultra_category_code', 64)->unique();
                $table->string('ultra_category_uuid', 64)->nullable()->index();
                $table->string('ultra_category_name', 255)->nullable();
                $table->unsignedBigInteger('category_id')->nullable()->index();
                $table->boolean('auto_import')->default(true);
                $table->timestamp('last_imported_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ultra_b2b_sync_state')) {
            Schema::create('ultra_b2b_sync_state', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ultra_b2b_sync_logs')) {
            Schema::create('ultra_b2b_sync_logs', function (Blueprint $table) {
                $table->id();
                $table->string('type', 32); // stock_sync | auto_import | manual_import
                $table->string('trigger', 32)->default('manual'); // manual | cron
                $table->string('status', 16)->default('ok'); // ok | error
                $table->unsignedInteger('categories_processed')->default(0);
                $table->unsignedInteger('created_count')->default(0);
                $table->unsignedInteger('updated_count')->default(0);
                $table->unsignedInteger('skipped_count')->default(0);
                $table->unsignedInteger('error_count')->default(0);
                $table->text('summary')->nullable();
                $table->longText('details')->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('ultra_b2b_sync_logs');
        Schema::dropIfExists('ultra_b2b_sync_state');
        Schema::dropIfExists('ultra_b2b_category_mappings');

        if (Schema::hasTable('product')) {
            Schema::table('product', function (Blueprint $table) {
                if (Schema::hasColumn('product', 'ultra_uuid')) {
                    $table->dropColumn('ultra_uuid');
                }
                if (Schema::hasColumn('product', 'ultra_code')) {
                    $table->dropColumn('ultra_code');
                }
            });
        }
    }
}
