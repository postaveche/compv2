<?php

namespace App\Console\Commands;

use App\Services\B2BAccentV2Service;
use Illuminate\Console\Command;

class B2BAccentV2AutoImport extends Command
{
    protected $signature = 'b2b:auto-import
        {--folder= : Rulează doar pentru un singur cod de folder B2B mapat}
        {--force : Ignoră setarea auto_import_enabled}';

    protected $description = 'Importă automat produse noi din categoriile B2B Accent asociate categoriilor locale (V2)';

    public function handle(B2BAccentV2Service $b2b): int
    {
        $settings = $b2b->getAutomationSettings();
        if (!$this->option('force') && empty($settings['auto_import_enabled'])) {
            $this->info('Auto-importul B2B (auto_import_enabled) este dezactivat din setări.');
            return 0;
        }

        $folderOpt = $this->option('folder');
        $onlyFolder = ($folderOpt !== null && $folderOpt !== '') ? (int) $folderOpt : null;

        $this->info('Pornire B2B V2 Auto-Import (doar categoriile B2B asociate categoriilor locale)...');

        try {
            $report = $b2b->runAutoImportMappedFolders('cron', $onlyFolder);
            $this->info($report['summary']);
            return 0;
        } catch (\Throwable $e) {
            $this->error('Eroare B2B Auto-Import: ' . $e->getMessage());
            $b2b->recordSyncLog([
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
