<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAutomationToB2bV2Tables extends Migration
{
    public function up()
    {
        if (Schema::hasTable('b2b_v2_folder_mappings') && !Schema::hasColumn('b2b_v2_folder_mappings', 'auto_import')) {
            Schema::table('b2b_v2_folder_mappings', function (Blueprint $table) {
                $table->boolean('auto_import')->default(true)->after('category_id');
            });
        }

        if (!Schema::hasTable('b2b_v2_sync_logs')) {
            Schema::create('b2b_v2_sync_logs', function (Blueprint $table) {
                $table->id();
                $table->string('type', 40); // stock_sync | auto_import
                $table->string('trigger', 20)->default('cron'); // cron | manual
                $table->string('status', 20)->default('ok'); // ok | error
                $table->unsignedInteger('folders_processed')->default(0);
                $table->unsignedInteger('created_count')->default(0);
                $table->unsignedInteger('updated_count')->default(0);
                $table->unsignedInteger('skipped_count')->default(0);
                $table->unsignedInteger('error_count')->default(0);
                $table->text('summary')->nullable();
                $table->longText('details')->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->timestamp('created_at')->useCurrent();

                $table->index(['type', 'created_at']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('b2b_v2_sync_logs');
        if (Schema::hasTable('b2b_v2_folder_mappings') && Schema::hasColumn('b2b_v2_folder_mappings', 'auto_import')) {
            Schema::table('b2b_v2_folder_mappings', function (Blueprint $table) {
                $table->dropColumn('auto_import');
            });
        }
    }
}
