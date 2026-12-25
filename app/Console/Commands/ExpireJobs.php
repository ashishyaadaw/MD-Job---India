<?php

namespace App\Console\Commands;

use App\Services\JobListingService;
use Illuminate\Console\Command;

class ExpireJobs extends Command
{
    protected $signature = 'jobs:expire';

    protected $description = 'Mark approved job listings past their expiry date as expired';

    public function handle(JobListingService $service): int
    {
        $this->info('Expired '.$service->expireDue().' listing(s).');

        return self::SUCCESS;
    }
}
