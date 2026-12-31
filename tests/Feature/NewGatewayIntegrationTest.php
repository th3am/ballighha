<?php

namespace Tests\Feature;

use App\Models\StatusPost;
use App\Models\StatusContent;
use App\Models\User;
use App\Models\WhatsappSession;
use App\Services\StatusSchedulerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewGatewayIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_creation_and_status_publishing_use_the_new_gateway_contract(): void
    {
        config()->set('services.whatsapp_gateway.base_url', 'http://127.0.0.1:3000/api');
        config()->set('services.whatsapp_gateway.api_key', 'test-secret');
        $user = User::factory()->create();
        $this->actingAs($user);

        Http::fake(function ($request) {
            $this->assertSame('test-secret', $request->header('X-API-Key')[0] ?? null);
            $url = $request->url();

            if (str_ends_with($url, '/api/sessions') && $request->method() === 'POST') {
                $this->assertSame('u'.$this->app['auth']->id().'-201234567890', $request['id']);
                return Http::response(['session' => ['id' => $request['id'], 'connection' => 'connecting']], 201);
            }
            if (str_ends_with($url, '/status/text')) {
                $this->assertSame('Subhan Allah', $request['text']);
                $this->assertSame('privacy', $request['audience']);
                return Http::response(['messageId' => '3EB012345'], 201);
            }
            return Http::response(['connection' => 'open', 'me' => ['id' => '201234567890@s.whatsapp.net']], 200);
        });

        $created = $this->postJson('/api/v1/whatsapp-sessions', ['whatsapp_number' => '201234567890'])
            ->assertCreated()->json('session');
        $this->assertSame('u'.$user->id.'-201234567890', $created['gateway_session_id']);

        $this->getJson('/api/v1/whatsapp-sessions/'.$created['id'])
            ->assertOk()->assertJsonPath('connection', 'open');
        $this->assertSame('ready', $user->whatsappSessions()->first()->status);

        $this->postJson('/api/v1/whatsapp-sessions/'.$created['id'].'/status/send-text', [
            'text' => 'Subhan Allah',
        ])->assertCreated()->assertJsonPath('messageId', '3EB012345');
        $this->assertSame('3EB012345', StatusPost::query()->first()->gateway_status_id);
    }

    public function test_scheduled_media_payload_matches_the_new_gateway_schema(): void
    {
        $content = new StatusContent([
            'type' => 'image',
            'file_url' => 'https://example.com/reminder.jpg',
            'mime_type' => 'image/jpeg',
            'caption' => 'Daily reminder',
        ]);

        $this->assertSame([
            'image' => ['url' => 'https://example.com/reminder.jpg'],
            'audience' => 'privacy',
            'caption' => 'Daily reminder',
            'mimetype' => 'image/jpeg',
        ], app(StatusSchedulerService::class)->buildPayload($content));
    }

    public function test_scheduled_text_ignores_legacy_recipient_overrides(): void
    {
        $content = new StatusContent([
            'type' => 'text',
            'body' => 'Daily reminder',
            'metadata' => [
                'backgroundColor' => '#123456',
                'recipients' => ['15550000001@s.whatsapp.net'],
            ],
        ]);

        $this->assertSame([
            'text' => 'Daily reminder',
            'audience' => 'privacy',
            'backgroundColor' => '#123456',
        ], app(StatusSchedulerService::class)->buildPayload($content));
    }

    public function test_profile_and_current_statuses_are_scoped_to_the_session_owner(): void
    {
        config()->set('services.whatsapp_gateway.base_url', 'http://127.0.0.1:3000/api');
        $owner = User::factory()->create();
        $session = WhatsappSession::query()->create([
            'user_id' => $owner->id,
            'gateway_session_id' => 'u'.$owner->id.'-201234567890',
            'whatsapp_number' => '201234567890',
            'name' => '201234567890',
            'status' => 'ready',
        ]);

        Http::fake([
            '*/info' => Http::response([
                'session' => $session->gateway_session_id,
                'phoneNumber' => '201234567890',
                'name' => 'Profile Name',
                'profilePictureUrl' => null,
                'about' => 'Available',
            ]),
            '*/statuses' => Http::response([
                'session' => $session->gateway_session_id,
                'count' => 1,
                'statuses' => [[
                    'id' => '3EB012345', 'type' => 'text', 'text' => 'Hello',
                    'timestamp' => 1797370000, 'expiresAt' => 1797456400,
                    'source' => 'sync', 'fromMe' => true,
                ]],
            ]),
        ]);

        $this->actingAs($owner)
            ->getJson('/api/v1/whatsapp-sessions/'.$session->id.'/info')
            ->assertOk()->assertJsonPath('name', 'Profile Name');
        $this->getJson('/api/v1/whatsapp-sessions/'.$session->id.'/statuses')
            ->assertOk()->assertJsonPath('statuses.0.text', 'Hello');
        $this->getJson('/api/v1/whatsapp-sessions/'.$session->id.'/status/stories')
            ->assertOk()->assertJsonPath('count', 1);

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/whatsapp-sessions/'.$session->id.'/info')->assertNotFound();
        $this->getJson('/api/v1/whatsapp-sessions/'.$session->id.'/statuses')->assertNotFound();
    }

    public function test_all_statuses_and_status_deletion_are_scoped_to_the_session_owner(): void
    {
        config()->set('services.whatsapp_gateway.base_url', 'http://127.0.0.1:3000/api');
        $owner = User::factory()->create();
        $session = WhatsappSession::query()->create([
            'user_id' => $owner->id,
            'gateway_session_id' => 'u'.$owner->id.'-201234567890',
            'whatsapp_number' => '201234567890',
            'name' => '201234567890',
            'status' => 'ready',
        ]);

        Http::fake(function ($request) use ($session) {
            $prefix = 'http://127.0.0.1:3000/api/sessions/'.$session->gateway_session_id;
            $this->assertTrue(str_starts_with($request->url(), $prefix));

            if ($request->method() === 'GET' && $request->url() === $prefix.'/statuses/all') {
                return Http::response(['count' => 1, 'statuses' => [[
                    'id' => 'CONTACT1', 'fromMe' => false, 'sender' => '123@lid',
                ]]]);
            }

            if ($request->method() === 'DELETE' && $request->url() === $prefix.'/statuses/OWN1') {
                return Http::response(['ok' => true, 'id' => 'OWN1']);
            }

            return Http::response(['error' => ['code' => 'unexpected_request']], 404);
        });

        $this->actingAs($owner);
        $this->getJson('/api/v1/whatsapp-sessions/'.$session->id.'/statuses/all')
            ->assertOk()->assertJsonPath('statuses.0.fromMe', false);
        $this->deleteJson('/api/v1/whatsapp-sessions/'.$session->id.'/statuses/OWN1')
            ->assertOk()->assertJsonPath('ok', true);
        $this->deleteJson('/api/v1/whatsapp-sessions/'.$session->id.'/status/OWN1')
            ->assertOk()->assertJsonPath('id', 'OWN1');

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/whatsapp-sessions/'.$session->id.'/statuses/all')->assertNotFound();
        $this->deleteJson('/api/v1/whatsapp-sessions/'.$session->id.'/statuses/OWN1')->assertNotFound();
        Http::assertSentCount(3);
    }
}
