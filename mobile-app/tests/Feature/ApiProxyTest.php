<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiProxyTest extends TestCase
{
    public function test_it_forwards_bearer_auth_and_query_without_cookies(): void
    {
        Http::fake(['ballighha.raddak.com/*' => Http::response(['sessions' => []], 200)]);

        $this->withToken('mobile-token')
            ->getJson('/api/v1/whatsapp-sessions?page=2')
            ->assertOk()
            ->assertJson(['sessions' => []]);

        Http::assertSent(function (ClientRequest $request) {
            return $request->url() === 'https://ballighha.raddak.com/api/v1/whatsapp-sessions?page=2'
                && $request->hasHeader('Authorization', 'Bearer mobile-token')
                && ! $request->hasHeader('Cookie');
        });
    }

    public function test_it_keeps_the_upstream_status_and_body(): void
    {
        Http::fake(['ballighha.raddak.com/*' => Http::response(['message' => 'Invalid login'], 422)]);

        $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'wrong'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Invalid login']);

        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'POST'
            && $request->data()['email'] === 'a@example.com');
    }

    public function test_it_forwards_uploads_and_nested_fields(): void
    {
        Http::fake(['ballighha.raddak.com/*' => Http::response(['id' => 1], 201)]);

        $this->withToken('mobile-token')->post('/api/v1/status-contents', [
            'type' => 'image',
            'metadata' => ['template_key' => 'portrait'],
            'file' => UploadedFile::fake()->image('story.jpg'),
        ])->assertCreated();

        Http::assertSent(function (ClientRequest $request) {
            $body = $request->body();

            return $request->method() === 'POST'
                && str_contains($body, 'story.jpg')
                && str_contains($body, 'metadata[template_key]')
                && str_contains($body, 'portrait');
        });
    }

    public function test_it_rejects_unconfigured_remote_api(): void
    {
        config()->set('services.story_api.url', 'http://127.0.0.1:3000');

        $this->getJson('/api/v1/auth/me')->assertStatus(503);
    }
}
