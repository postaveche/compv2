<?php

namespace App\Console\Commands;

use App\Services\B2BAccentV2Service;
use Illuminate\Console\Command;

class B2BAccentV2SyncStock extends Command
{
    protected $signature = 'b2b:sync-stock
        {--full : Rulează sincronizare completă de la transaction_id = 0}
        {--force : Ignoră setarea auto_sync_enabled}';

    protected $description = 'Sincronizează automat prețurile și stocurile produselor B2B Accent (V2)';

    public function handle(B2BAccentV2Service $b2b): int
    {
        $settings = $b2b->getAutomationSettings();
        if (!$this->option('force') && empty($settings['auto_sync_enabled'])) {
            $this->info('Sincronizarea automată B2B (auto_sync_enabled) este dezactivată din setări.');
            return 0;
        }

        $full = (bool) $this->option('full');
        $this->info('Pornire B2B V2 Sync (' . ($full ? 'COMPLET' : 'INCREMENTAL') . ')...');

        try {
            $report = $b2b->syncCatalogAndStock([
                'full_sync' => $full,
                'trigger' => 'cron',
                'price_field' => $settings['price_field'],
                'active_mode' => $settings['active_mode'],
            ]);

            $this->info($report['summary']);
            $this->info('Transaction ID: ' . $report['from_transaction_id'] . ' -> ' . $report['new_transaction_id']);
            return 0;
        } catch (\Throwable $e) {
            $this->error('Eroare B2B Sync: ' . $e->getMessage());
            $b2b->recordSyncLog([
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
