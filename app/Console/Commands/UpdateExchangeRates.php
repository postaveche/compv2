<?php

namespace App\Console\Commands;

use App\Http\Controllers\CursController;
use Illuminate\Console\Command;

class UpdateExchangeRates extends Command
{
    protected $signature = 'curs:update {--force : Re-fetch and overwrite today\'s exchange rate even if already saved}';
    protected $description = 'Actualizează cursul valutar zilnic (MAIB) de pe curs.md și golește cache-ul de prețuri.';

    public function handle(): int
    {
        $result = CursController::updateRates((bool) $this->option('force'));

        if (!$result['ok']) {
            $this->error($result['message'] ?? 'Eroare la actualizarea cursului valutar.');
            return 1;
        }

        $this->info($result['message']);
        return 0;
    }
}
