<?php

namespace App\Console\Commands;

use App\Services\MobileReleaseService;
use Illuminate\Console\Command;
use Throwable;

class CheckMobileRelease extends Command
{
    protected $signature = 'mobile-push:check-release {--force}';
    protected $description = 'Cache a published Android release and enqueue one update announcement';

    public function handle(MobileReleaseService $releases): int
    {
        if (!config('mobile_push.release_checks') && !$this->option('force')) return self::SUCCESS;
        try {
            $release = $releases->sync();
            $this->info($release ? 'Android release '.$release['version'].' is ready.' : 'No ready Android release.');
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Release sync failed. Check GitHub permissions, network and private storage permissions.');
            return self::FAILURE;
        }
    }
}
