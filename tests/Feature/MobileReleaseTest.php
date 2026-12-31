<?php

namespace Tests\Feature;

use App\Models\MobilePushCampaign;
use App\Services\MobileReleaseService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MobileReleaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertSuccessful();
        $this->app->useStoragePath(sys_get_temp_dir().'/ballighha-release-test-'.bin2hex(random_bytes(6)));
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path());
        parent::tearDown();
    }

    private function releases(): array
    {
        return [[ 'id' => 11, 'draft' => false, 'prerelease' => true, 'published_at' => '2026-12-31T00:00:00Z', 'tag_name' => 'v0.1.3-preview.1',
            'assets' => [['id' => 22, 'name' => 'ballighha-0.1.3.apk', 'state' => 'uploaded', 'size' => 3, 'digest' => 'sha256:'.hash('sha256', 'apk')]],
        ]];
    }

    public function test_ready_release_is_cached_before_one_campaign_is_created(): void
    {
        config(['mobile_push.github_token' => 'server-test-secret']);
        Http::fake([
            'api.github.com/repos/th3am/ballighha/releases?*' => Http::response($this->releases()),
            'api.github.com/repos/th3am/ballighha/releases/assets/22' => Http::response('apk', 200, ['Content-Type' => 'application/octet-stream']),
        ]);
        $service = app(MobileReleaseService::class);
        $release = $service->sync();
        $this->assertSame('0.1.3', $release['version']);
        $this->assertSame('apk', file_get_contents($service->apkPath($release)));
        $service->sync();
        $this->assertSame(1, MobilePushCampaign::count());
        $this->get('/mobile-updates')->assertOk()->assertSee('0.1.3')->assertDontSee('server-test-secret');
        $this->get('/mobile-updates/download')->assertOk()->assertDownload('ballighha-0.1.3.apk');
    }

    public function test_untrusted_asset_redirect_is_rejected_without_broadcasting(): void
    {
        Http::fake([
            'api.github.com/repos/th3am/ballighha/releases?*' => Http::response($this->releases()),
            'api.github.com/repos/th3am/ballighha/releases/assets/22' => Http::response('', 302, ['Location' => 'http://127.0.0.1/private']),
        ]);
        try { app(MobileReleaseService::class)->sync(); $this->fail('Unsafe redirect was accepted'); }
        catch (\RuntimeException $e) { $this->assertSame('untrusted_download_redirect', $e->getMessage()); }
        $this->assertSame(0, MobilePushCampaign::count());
    }
}
