<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SeedSampleCorrectiveWorkOrders extends Command
{
    protected $signature = 'demo:seed-correctives';

    protected $description = 'Seed sample corrective work orders with status history, on-hold SLA freeze, and spare parts (uses WorkOrderSeeder).';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('demo:seed-correctives is disabled in production.');

            return self::FAILURE;
        }

        $this->info('Seeding sample corrective work orders...');

        $exit = Artisan::call('db:seed', [
            '--class' => 'Database\\Seeders\\WorkOrderSeeder',
            '--force' => true,
        ]);

        $this->output->write(Artisan::output());

        if ($exit !== 0) {
            $this->error('Seeding failed.');

            return self::FAILURE;
        }

        $this->info('Done.');

        return self::SUCCESS;
    }
}
