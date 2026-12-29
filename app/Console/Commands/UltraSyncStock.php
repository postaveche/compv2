<?php

namespace App\Console\Commands;

use App\Services\UltraB2BService;
use Illuminate\Console\Command;

class UltraSyncStock extends Command
{
    protected $signature = 'ultra:sync-stock {--full : Reconcile all local Ultra products via /api/product/batch} {--force : Run even if auto_sync_enabled is off}';
    protected $description = 'Sincronizează stocul și prețurile produselor Ultra B2B (incremental via /api/changes sau complet via /api/product/batch).';

    public function handle(UltraB2BService $ultra): int
    {
        if (!$ultra->isConfigured()) {
            $this->warn('Ultra B2B nu este configurat în .env (ULTRA_B2B_USERNAME / ULTRA_B2B_PASSWORD lipsesc).');
            return 0;
        }

        $settings = $ultra->getAutomationSettings();
        if (!$this->option('force') && empty($settings['auto_sync_enabled'])) {
            $this->info('Ultra B2B auto-sync este dezactivat din panoul admin.');
            return 0;
        }

        $full = (bool) $this->option('full');
        $this->info('Pornire Ultra B2B Sync (' . ($full ? 'COMPLET' : 'INCREMENTAL') . ')...');

        try {
            $report = $ultra->syncCatalogAndStock([
                'full_sync' => $full,
                'trigger' => 'cron',
            ]);
            $this->info($report['summary']);
            return 0;
        } catch (\Throwable $e) {
            $this->error('Eroare Ultra B2B Sync: ' . $e->getMessage());
            $ultra->recordSyncLog([
                'type' => 'stock_sync',
                'trigger' => 'cron',
                'status' => 'error',
                'error_count' => 1,
                'summary' => 'Eroare: ' . $e->getMessage(),
            ]);
            return 1;
        }
    }
}
