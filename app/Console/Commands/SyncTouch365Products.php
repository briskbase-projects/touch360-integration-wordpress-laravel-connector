<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Models\Installation;
use Illuminate\Console\Command;
use App\Jobs\CallTouch365ApiJob;

class SyncTouch365Products extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-touch365-products';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Dispatching SyncTouch365Products...');
        
        // Dispatch the job (queued version)
        Installation::whereHas('license', function ($query) {
            $query->where('status', 'active');
        })->each(function ($installation) {
            CallTouch365ApiJob::dispatch('/api/product/option', $installation->id, ['last_updated' => Carbon::now()->subDays(30)->format('Y-m-d H:i:s')])->onQueue('products_'. $installation->id);
        });

        $this->info('Job dispatched successfully.');
    }
}
