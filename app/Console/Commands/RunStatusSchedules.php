<?php

namespace App\Console\Commands;

use App\Services\StatusSchedulerService;
use Illuminate\Console\Command;

class RunStatusSchedules extends Command
{
    protected $signature = 'status-schedules:run';

    protected $description = 'Publish WhatsApp statuses that are due according to active schedules.';

    public function handle(StatusSchedulerService $scheduler): int
    {
        $results = $scheduler->runDue();

        $this->info('Processed '.count($results).' due schedule rule(s).');

        foreach ($results as $result) {
            $this->line(json_encode($result, JSON_UNESCAPED_SLASHES));
        }

        return self::SUCCESS;
    }
}
