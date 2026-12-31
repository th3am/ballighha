<?php

namespace Tests\Feature;

use App\Models\MobilePushCampaign;
use App\Models\MobilePushDevice;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class MobilePushTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertSuccessful();
        config(['mobile_push.credentials' => base_path('composer.json')]);
        Http::preventStrayRequests();
    }

    private function device(User $user, bool $enabled = true): MobilePushDevice
    {
        $token = str_repeat('fcm_test_', 20).$user->id;
        return MobilePushDevice::create(['user_id' => $user->id, 'installation_id' => (string) \Illuminate\Support\Str::uuid(),
            'token' => $token, 'token_hash' => hash('sha256', $token), 'enabled' => $enabled, 'last_seen_at' => now()]);
    }

    public function test_only_admins_can_send_or_list_broadcasts(): void
    {
        $this->getJson('/api/v1/admin/mobile-notifications')->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/admin/mobile-notifications')->assertForbidden();
        $this->postJson('/api/v1/admin/mobile-notifications', ['title' => 'Hello', 'body' => 'Body'])->assertForbidden();
    }

    public function test_device_registration_encrypts_token_and_is_idempotent(): void
    {
        Sanctum::actingAs($user = User::factory()->create());
        $data = ['installation_id' => (string) \Illuminate\Support\Str::uuid(), 'token' => str_repeat('test_fcm_', 20), 'enabled' => true, 'app_version' => '0.1.2'];
        $this->putJson('/api/v1/mobile-push/device', $data)->assertOk()->assertExactJson(['enabled' => true]);
        $this->putJson('/api/v1/mobile-push/device', $data)->assertOk();
        $this->assertDatabaseCount('mobile_push_devices', 1);
        $this->assertNotSame($data['token'], DB::table('mobile_push_devices')->value('token'));
        $this->assertSame($data['token'], MobilePushDevice::first()->token);
        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson('/api/v1/mobile-push/device/'.$data['installation_id'])->assertOk();
        $this->assertTrue(MobilePushDevice::first()->enabled);
        Sanctum::actingAs($user);
        $this->deleteJson('/api/v1/mobile-push/device/'.$data['installation_id'])->assertOk();
        $this->assertFalse(MobilePushDevice::first()->enabled);
    }

    public function test_broadcast_only_snapshots_opted_in_devices_and_acceptance_is_not_delivery(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->device($admin);
        $this->device(User::factory()->create(), false);
        Sanctum::actingAs($admin);
        $this->postJson('/api/v1/admin/mobile-notifications', ['title' => 'تنبيه', 'body' => 'نص تجريبي'])->assertStatus(202);
        $this->assertDatabaseCount('mobile_push_deliveries', 1);
        $this->assertDatabaseHas('mobile_push_deliveries', ['status' => 'pending']);
        $fake = Mockery::mock(FcmService::class);
        $fake->shouldReceive('send')->once()->andReturn(['sent' => true]);
        $this->app->instance(FcmService::class, $fake);
        $this->artisan('mobile-push:send')->assertSuccessful();
        $this->assertDatabaseHas('mobile_push_deliveries', ['status' => 'sent', 'attempts' => 1]);
        $this->artisan('mobile-push:send')->assertSuccessful();
        $this->assertDatabaseHas('mobile_push_campaigns', ['status' => 'completed']);
    }

    public function test_cancelled_campaign_does_not_send(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->device($admin);
        $campaign = MobilePushCampaign::enqueue(['title' => 'test', 'body' => 'test']);
        Sanctum::actingAs($admin);
        $this->postJson('/api/v1/admin/mobile-notifications/'.$campaign->id.'/cancel')->assertOk();
        $fake = Mockery::mock(FcmService::class);
        $fake->shouldNotReceive('send');
        $this->app->instance(FcmService::class, $fake);
        $this->artisan('mobile-push:send')->assertSuccessful();
        $this->assertDatabaseHas('mobile_push_deliveries', ['status' => 'cancelled']);
    }

    public function test_invalid_tokens_are_disabled(): void
    {
        $device = $this->device(User::factory()->create());
        MobilePushCampaign::enqueue(['title' => 'test', 'body' => 'test']);
        $fake = Mockery::mock(FcmService::class);
        $fake->shouldReceive('send')->once()->andReturn(['sent' => false, 'retry' => false, 'code' => 'UNREGISTERED']);
        $this->app->instance(FcmService::class, $fake);
        $this->artisan('mobile-push:send')->assertSuccessful();
        $this->assertFalse($device->fresh()->enabled);
        $this->assertDatabaseHas('mobile_push_deliveries', ['status' => 'failed', 'error_code' => 'UNREGISTERED']);
    }
}
