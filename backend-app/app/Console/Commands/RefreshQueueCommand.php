<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Controllers\QueueController;
use App\Models\Customer;
use Carbon\Carbon;

class RefreshQueueCommand extends Command
{
    protected $signature = 'queue:refresh';
    protected $description = 'Refresh queue priorities based on waiting time';

    public function handle()
    {
        $queueController = new QueueController();
        $queueController->refreshQueue();
        
        $this->info('Queue refreshed at: ' . now()->toDateTimeString());
    }
}