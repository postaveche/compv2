<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\B2BAccentV2Service;
use App\Services\ProductFilterService;
use Illuminate\Console\Command;

class B2BAccentV2FetchSpecs extends Command
{
    protected $signature = 'b2b:fetch-specs
        {--all : Re-descarcă caracteristicile pentru TOATE produsele B2B (inclusiv cele care au deja product_info)}
        {--limit=0 : Limitează numărul de produse procesate (0 = fără limită)}';

    protected $description = 'Descarcă caracteristicile (hardproperty) din B2B Accent pentru produsele existente și le indexează automat în filtre';

    public function handle(B2BAccentV2Service $b2b): int
    {
        $forceAll = (bool) $this->option('all');
        $limit = max(0, (int) $this->option('limit'));

        $query = Product::whereNotNull('b2b_code')
            ->where('b2b_code', '>', 0)
            ->orderByDesc('active')
            ->orderBy('id');

        if (!$forceAll) {
            $query->where(function ($q) {
                $q->whereNull('product_info')
                    ->orWhere('product_info', '')
                    ->orWhere('product_info', '[]');
            });
        }

        if ($limit > 0) {
            $query->limit($limit);
        }

        $products = $query->get(['id', 'b2b_code', 'sku', 'name_ro', 'product_info']);
        $total = $products->count();

        if ($total === 0) {
            $this->info('Toate produsele B2B au deja caracteristici (product_info). Rulează cu --all pentru reîmprospătare completă.');
            return 0;
        }

        $this->info("Se descarcă caracteristicile pentru {$total} produse B2B...");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $updated = 0;
        $empty = 0;
        $errors = 0;
        $indexedAttrs = 0;

        foreach ($products as $product) {
            try {
                $json = $b2b->fetchProductPropertiesJson((int) $product->b2b_code);
                if ($json !== null) {
                    $product->product_info = $json;
                    $product->save();
                    $indexedAttrs += ProductFilterService::indexProduct($product);
                    $updated++;
                } else {
                    $empty++;
                }
            } catch (\Throwable $e) {
                $errors++;
                $this->newLine();
                $this->warn("Eroare produs #{$product->id} (B2B {$product->b2b_code}): {$e->getMessage()}");
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Finalizat! Actualizate: {$updated} | Fără caracteristici în B2B: {$empty} | Erori: {$errors} | Atribute indexate în filtre: {$indexedAttrs}");

        return 0;
    }
}
