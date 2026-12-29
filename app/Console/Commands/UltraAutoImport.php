<?php

namespace App\Console\Commands;

use App\Services\UltraB2BService;
use Illuminate\Console\Command;

class UltraAutoImport extends Command
{
    protected $signature = 'ultra:auto-import {--category= : Import only a specific mapped ultra_category_code} {--force : Run even if auto_import_enabled is off}';
    protected $description = 'Importă automat produsele noi din categoriile Ultra B2B mapate către categorii locale Comp.MD.';

    public function handle(UltraB2BService $ultra): int
    {
        if (!$ultra->isConfigured()) {
            $this->warn('Ultra B2B nu este configurat în .env (ULTRA_B2B_USERNAME / ULTRA_B2B_PASSWORD lipsesc).');
            return 0;
        }

        $settings = $ultra->getAutomationSettings();
        if (!$this->option('force') && empty($settings['auto_import_enabled'])) {
            $this->info('Ultra B2B auto-import este dezactivat din panoul admin.');
            return 0;
        }

        $onlyCat = $this->option('category') ? trim((string) $this->option('category')) : null;
        $this->info('Pornire Ultra B2B Auto-Import...');

        try {
            $report = $ultra->runAutoImportMappedCategories('cron', $onlyCat);
            $this->info($report['summary']);
            return 0;
        } catch (\Throwable $e) {
            $this->error('Eroare Ultra B2B Auto-Import: ' . $e->getMessage());
            $ultra->recordSyncLog([
                'type' => 'auto_import',
                'trigger' => 'cron',
                'status' => 'error',
                'error_count' => 1,
                'summary' => 'Eroare: ' . $e->getMessage(),
            ]);
            return 1;
        }
    }
}
