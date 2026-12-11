<?php

namespace App\Console\Commands;

use App\Services\ProductFilterService;
use Illuminate\Console\Command;

class IndexProductFilters extends Command
{
    protected $signature = 'products:index-filters';
    protected $description = 'Extrage și indexează automat caracteristicile produselor (product_info) în tabela product_attributes pentru filtrele de categorii';

    public function handle(): int
    {
        $this->info('Indexare atribute pentru filtre...');
        $result = ProductFilterService::reindexAll();
        $this->info("Finalizat! Produse scanate: {$result['products']} | Atribute indexate: {$result['attributes']}");
        return 0;
    }
}
