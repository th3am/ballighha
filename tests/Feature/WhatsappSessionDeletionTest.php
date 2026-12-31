<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WhatsappSessionDeletionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'services.whatsapp_gateway.base_url' => 'http://gateway.test/api']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertSuccessful();
        Http::preventStrayRequests();
    }

    private function fixtureSession(): WhatsappSession
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        return $user->whatsappSessions()->create(['gateway_session_id' => 'u1-201234567890', 'whatsapp_number' => '201234567890', 'name' => 'test', 'status' => 'disconnected']);
    }

    public function test_deleting_an_offline_number_deletes_its_gateway_session_first(): void
    {
        $session = $this->fixtureSession();
        Http::fake(['gateway.test/*' => Http::response(['ok' => true])]);
        $this->deleteJson('/api/v1/whatsapp-sessions/'.$session->id)->assertOk()->assertJson(['ok' => true]);
        Http::assertSent(fn ($request) => $request->method() === 'DELETE' && str_ends_with($request->url(), '/sessions/u1-201234567890'));
        $this->assertDatabaseMissing('whatsapp_sessions', ['id' => $session->id]);
    }

    public function test_gateway_cleanup_failure_keeps_the_local_record_for_retry(): void
    {
        $session = $this->fixtureSession();
        Http::fake(['gateway.test/*' => Http::response(['error' => ['code' => 'session_cleanup_failed']], 500)]);
        $this->deleteJson('/api/v1/whatsapp-sessions/'.$session->id)->assertStatus(500);
        $this->assertDatabaseHas('whatsapp_sessions', ['id' => $session->id]);
    }

    public function test_only_a_confirmed_missing_gateway_session_allows_local_cleanup(): void
    {
        $session = $this->fixtureSession();
        Http::fake(['gateway.test/*' => Http::sequence()->push(['message' => 'route not found'], 404)->push(['error' => ['code' => 'session_not_found']], 404)]);
        $this->deleteJson('/api/v1/whatsapp-sessions/'.$session->id)->assertNotFound();
        $this->assertDatabaseHas('whatsapp_sessions', ['id' => $session->id]);
        $this->deleteJson('/api/v1/whatsapp-sessions/'.$session->id)->assertOk();
        $this->assertDatabaseMissing('whatsapp_sessions', ['id' => $session->id]);
    }

    public function test_another_user_cannot_delete_the_number(): void
    {
        $session = $this->fixtureSession();
        Sanctum::actingAs(User::factory()->create());
        Http::fake();
        $this->deleteJson('/api/v1/whatsapp-sessions/'.$session->id)->assertNotFound();
        Http::assertNothingSent();
    }
}
