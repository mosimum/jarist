<?php

namespace App\Console\Commands;

use App\Models\GscProperty;
use App\Modules\Seo\Services\GscService;
use Illuminate\Console\Command;

class SyncSearchConsole extends Command
{
    protected $signature = 'gsc:sync';

    protected $description = 'Sync Search Console data for connected properties';

    public function handle(GscService $gsc): int
    {
        $properties = GscProperty::where('status', 'connected')->get();
        $synced = 0;

        foreach ($properties as $property) {
            try {
                $result = $gsc->sync($property);
                $synced += $result['synced'];
                $this->info("{$property->property}: {$result['synced']} rows");
            } catch (\Throwable $e) {
                $this->warn("{$property->property}: {$e->getMessage()}");
            }
        }

        $this->info("Synced {$synced} rows.");

        return self::SUCCESS;
    }
}
