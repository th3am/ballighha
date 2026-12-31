<?php

// Prepare the existing native project without deleting its incremental build cache.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (Native\Mobile\Edge\NativeRouter::registeredRoutes() === []) {
    require __DIR__.'/../routes/mobile.php';
}

$command = new class extends Native\Mobile\Commands\PackageCommand {
    protected $signature = 'ballighha:prepare-release {--plugins-only}';

    public function handle(): int
    {
        $this->buildType = 'release';
        $this->platform = 'android';
        if (!$this->option('plugins-only')) $this->prepareAndroidBuild(false, true, false);
        return $this->compileAndroidPlugins() ? self::SUCCESS : self::FAILURE;
    }
};
$command->setLaravel($app);
exit($command->run(new Symfony\Component\Console\Input\ArrayInput(['--plugins-only' => in_array('--plugins-only', $_SERVER['argv'], true)]), new Symfony\Component\Console\Output\ConsoleOutput()));
