<?php

namespace Tests\Feature;

use App\Models\StatusCategory;
use App\Models\StatusContent;
use App\Models\StatusSchedule;
use App\Models\User;
use App\Models\WhatsappSession;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class SimpleStatusSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private function makeSession(User $user): WhatsappSession
    {
        return WhatsappSession::query()->create([
            'user_id' => $user->id,
            'gateway_session_id' => 'u'.$user->id.'-201234567890',
            'whatsapp_number' => '201234567890',
            'name' => '201234567890',
            'status' => 'ready',
        ]);
    }

    private function content(User $user, StatusCategory $category): StatusContent
    {
        return StatusContent::query()->create([
            'user_id' => $user->id,
            'status_category_id' => $category->id,
            'visibility' => 'private',
            'type' => 'text',
            'body' => 'ذكر',
            'is_active' => true,
        ]);
    }

    public function test_simple_schedule_uses_folder_and_selected_items_without_leaving_the_folder(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);
        $folder = StatusCategory::query()->create(['name' => 'أذكار', 'slug' => 'azkar', 'is_active' => true]);
        $child = StatusCategory::query()->create(['name' => 'صباح', 'slug' => 'morning', 'parent_id' => $folder->id, 'is_active' => true]);
        $content = $this->content($user, $child);
        $this->content($user, $child);
        $other = $this->content($user, StatusCategory::query()->create(['name' => 'آخر', 'slug' => 'other', 'is_active' => true]));
        $this->actingAs($user);

        $payload = [
            'whatsapp_session_id' => $session->id,
            'category_id' => $folder->id,
            'content_ids' => [$other->id],
            'days' => ['saturday', 'monday'],
            'time' => '09:00',
            'timezone' => 'Africa/Cairo',
            'order' => 'random',
        ];

        $this->postJson('/api/v1/status-schedules/simple', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('status_schedules', 0);

        $payload['content_ids'] = [$content->id];
        $response = $this->postJson('/api/v1/status-schedules/simple', $payload)
            ->assertCreated()
            ->assertJsonPath('schedule.rules.0.content_ids.0', $content->id)
            ->assertJsonPath('schedule.rules.0.allow_fallback', false);
        $schedule = StatusSchedule::query()->findOrFail($response->json('schedule.id'));
        $this->assertSame($content->id, app(\App\Services\StatusSchedulerService::class)->selectContent($schedule->rules()->first())->id);

        $payload['content_ids'] = [];
        $payload['order'] = 'sequence';
        $this->patchJson('/api/v1/status-schedules/'.$schedule->id.'/simple', $payload)
            ->assertOk()
            ->assertJsonPath('schedule.rules.0.selection_mode', 'sequence');
    }

    public function test_empty_folder_and_other_users_session_are_rejected(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $folder = StatusCategory::query()->create(['name' => 'فارغ', 'slug' => 'empty', 'is_active' => true]);
        $this->actingAs($user);
        $payload = [
            'whatsapp_session_id' => $this->makeSession($other)->id,
            'category_id' => $folder->id,
            'days' => ['sunday'],
            'time' => '10:00',
            'timezone' => 'Africa/Cairo',
            'order' => 'random',
        ];
        $this->postJson('/api/v1/status-schedules/simple', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('whatsapp_session_id');
        $payload['whatsapp_session_id'] = $this->makeSession($user)->id;
        $this->postJson('/api/v1/status-schedules/simple', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_simple_schedules_can_have_distinct_names_for_the_same_folder(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);
        $folder = StatusCategory::query()->create(['name' => 'أذكار', 'slug' => 'azkar', 'is_active' => true]);
        $this->content($user, $folder);
        $this->actingAs($user);

        $payload = [
            'whatsapp_session_id' => $session->id,
            'category_id' => $folder->id,
            'days' => ['saturday'],
            'time' => '09:00',
            'order' => 'random',
        ];

        $morning = $this->postJson('/api/v1/status-schedules/simple', [
            ...$payload, 'name' => 'أذكار الصباح',
        ])->assertCreated()->assertJsonPath('schedule.name', 'أذكار الصباح')
            ->assertJsonPath('schedule.rules.0.name', 'أذكار الصباح')
            ->json('schedule.id');

        $this->postJson('/api/v1/status-schedules/simple', [
            ...$payload, 'name' => 'أذكار المساء', 'time' => '18:00',
        ])->assertCreated()->assertJsonPath('schedule.name', 'أذكار المساء');

        $this->patchJson('/api/v1/status-schedules/'.$morning.'/simple', [
            ...$payload, 'time' => '10:00',
        ])->assertOk()->assertJsonPath('schedule.name', 'أذكار الصباح');

        $this->patchJson('/api/v1/status-schedules/'.$morning.'/simple', [
            ...$payload, 'name' => 'أذكار أول اليوم',
        ])->assertOk()->assertJsonPath('schedule.name', 'أذكار أول اليوم')
            ->assertJsonPath('schedule.rules.0.name', 'أذكار أول اليوم');

        $this->postJson('/api/v1/status-schedules/simple', [
            ...$payload, 'name' => 'ص',
        ])->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_media_urls_are_rejected_and_voice_requires_an_owned_upload(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);
        $this->actingAs($user);
        $this->postJson('/api/v1/status-contents', [
            'type' => 'image', 'file_url' => 'https://example.com/image.jpg',
        ])->assertUnprocessable()->assertJsonValidationErrors('file_url');
        $this->postJson('/api/v1/whatsapp-sessions/'.$session->id.'/status/send-image', [
            'url' => 'https://example.com/image.jpg',
        ])->assertUnprocessable()->assertJsonValidationErrors('content_id');

        $other = User::factory()->create();
        $voice = StatusContent::query()->create([
            'user_id' => $other->id, 'visibility' => 'private', 'type' => 'audio',
            'file_path' => 'status-contents/private/audio/test.ogg',
            'file_url' => 'https://example.com/storage/test.ogg',
            'mime_type' => 'audio/ogg; codecs=opus',
        ]);
        $this->postJson('/api/v1/whatsapp-sessions/'.$session->id.'/status/send-voice', [
            'content_id' => $voice->id,
        ])->assertNotFound();

        $voice->update(['user_id' => $user->id]);
        $this->assertSame([
            'audio' => ['url' => $voice->file_url],
            'audience' => 'privacy',
            'mimetype' => 'audio/ogg; codecs=opus',
            'backgroundColor' => '#1B4332',
        ], app(\App\Services\StatusSchedulerService::class)->buildPayload($voice));
        Http::fake(['*/status/voice' => Http::response(['messageId' => 'VOICE1'], 201)]);
        $this->postJson('/api/v1/whatsapp-sessions/'.$session->id.'/status/send-voice', [
            'content_id' => $voice->id,
            'backgroundColor' => '#125678',
        ])->assertCreated()->assertJsonPath('messageId', 'VOICE1');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/status/voice')
            && $request['audio']['url'] === $voice->file_url
            && $request['mimetype'] === 'audio/ogg; codecs=opus'
            && $request['audience'] === 'privacy'
            && $request['backgroundColor'] === '#125678');

        $voice->update(['metadata' => ['backgroundColor' => '#234567']]);
        $this->assertSame('#234567', app(\App\Services\StatusSchedulerService::class)->buildPayload($voice)['backgroundColor']);
    }

    public function test_editing_a_published_simple_schedule_can_publish_at_the_new_time(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);
        $folder = StatusCategory::query()->create(['name' => 'أذكار', 'slug' => 'azkar', 'is_active' => true]);
        $this->content($user, $folder);
        $this->actingAs($user);
        $payload = [
            'whatsapp_session_id' => $session->id,
            'category_id' => $folder->id,
            'days' => ['wednesday'],
            'time' => '09:00',
            'timezone' => 'Africa/Cairo',
            'order' => 'random',
        ];
        $response = $this->postJson('/api/v1/status-schedules/simple', $payload)->assertCreated();
        $scheduleId = $response->json('schedule.id');
        $this->assertNull($response->json('schedule.max_posts_per_day'));

        Http::fake([
            '*/status/text' => Http::response(['messageId' => 'PUBLISHED'], 201),
            '*/sessions/*' => Http::response(['connection' => 'open'], 200),
        ]);
        $scheduler = app(\App\Services\StatusSchedulerService::class);
        $this->assertSame('published', $scheduler->runDue(CarbonImmutable::parse('2026-12-16 09:00', 'Africa/Cairo'))[0]['status']);
        $this->assertSame('duplicate', $scheduler->runDue(CarbonImmutable::parse('2026-12-16 09:00', 'Africa/Cairo'))[0]['status']);

        $payload['time'] = '10:00';
        $this->patchJson('/api/v1/status-schedules/'.$scheduleId.'/simple', $payload)
            ->assertOk()->assertJsonPath('schedule.max_posts_per_day', null);
        $this->assertSame('published', $scheduler->runDue(CarbonImmutable::parse('2026-12-16 10:00', 'Africa/Cairo'))[0]['status']);
        $this->assertDatabaseCount('status_posts', 2);
    }

    public function test_legacy_simple_schedule_daily_cap_is_removed_without_touching_advanced_schedules(): void
    {
        $user = User::factory()->create();
        $session = $this->makeSession($user);
        $folder = StatusCategory::query()->create(['name' => 'أذكار', 'slug' => 'azkar', 'is_active' => true]);
        $this->content($user, $folder);
        $this->actingAs($user);
        $simpleId = $this->postJson('/api/v1/status-schedules/simple', [
            'whatsapp_session_id' => $session->id,
            'category_id' => $folder->id,
            'days' => ['wednesday'],
            'time' => '09:00',
            'order' => 'random',
        ])->assertCreated()->json('schedule.id');
        StatusSchedule::query()->findOrFail($simpleId)->update(['max_posts_per_day' => 1]);

        $advanced = StatusSchedule::query()->create([
            'user_id' => $user->id,
            'whatsapp_session_id' => $session->id,
            'name' => 'Advanced',
            'timezone' => 'Africa/Cairo',
            'max_posts_per_day' => 1,
        ]);
        $advanced->rules()->create([
            'name' => 'Video only',
            'days' => ['wednesday'],
            'time' => '09:00',
            'content_type' => 'video',
            'selection_mode' => 'random',
            'content_source' => 'both',
            'prevent_repeat_days' => 0,
            'allow_fallback' => false,
        ]);

        $migration = require database_path('migrations/2026_12_16_000003_remove_legacy_simple_schedule_daily_cap.php');
        $migration->up();

        $this->assertNull(StatusSchedule::query()->findOrFail($simpleId)->max_posts_per_day);
        $this->assertSame(1, $advanced->fresh()->max_posts_per_day);
    }

    public function test_audio_upload_is_converted_and_stored_as_ogg_opus(): void
    {
        $ffmpeg = (new ExecutableFinder())->find('ffmpeg');
        if (!$ffmpeg) {
            $this->markTestSkipped('ffmpeg is not installed on this machine.');
        }

        Storage::fake('public');
        $source = tempnam(sys_get_temp_dir(), 'voice-test-');
        try {
            (new Process([$ffmpeg, '-hide_banner', '-loglevel', 'error', '-y', '-f', 'lavfi',
                '-i', 'anullsrc=r=48000:cl=mono', '-t', '1', '-c:a', 'libopus', '-f', 'ogg', $source]))->mustRun();
            $this->actingAs(User::factory()->create());
            $response = $this->post('/api/v1/status-contents', [
                'type' => 'audio',
                'file' => new UploadedFile($source, 'voice.ogg', 'audio/ogg', null, true),
                'metadata' => ['backgroundColor' => '#234567'],
            ], ['Accept' => 'application/json']);
            $response->assertCreated()->assertJsonPath('content.mime_type', 'audio/ogg; codecs=opus');
            $response->assertJsonPath('content.metadata.backgroundColor', '#234567');
            $response->assertJsonPath('content.metadata.conversion_passes', 1);
            $this->assertSame('#234567', app(\App\Services\StatusSchedulerService::class)
                ->buildPayload(StatusContent::query()->findOrFail($response->json('content.id')))['backgroundColor']);
            Storage::disk('public')->assertExists($response->json('content.file_path'));
        } finally {
            @unlink($source);
        }
    }

    public function test_browser_webm_recording_is_normalized_before_voice_status(): void
    {
        $ffmpeg = (new ExecutableFinder())->find('ffmpeg');
        $ffprobe = (new ExecutableFinder())->find('ffprobe');
        if (!$ffmpeg || !$ffprobe) {
            $this->markTestSkipped('ffmpeg and ffprobe are required for this test.');
        }

        Storage::fake('public');
        $source = tempnam(sys_get_temp_dir(), 'browser-voice-');
        try {
            (new Process([
                $ffmpeg, '-hide_banner', '-loglevel', 'error', '-y',
                '-f', 'lavfi', '-i', 'sine=frequency=440:sample_rate=44100',
                '-ac', '2', '-t', '2', '-c:a', 'libopus', '-f', 'webm', $source,
            ]))->mustRun();
            $user = User::factory()->create();
            $session = $this->makeSession($user);
            $this->actingAs($user);
            $response = $this->post('/api/v1/status-contents', [
                'type' => 'audio',
                'recorded' => '1',
                'file' => new UploadedFile($source, 'recording.webm', 'audio/webm', null, true),
            ], ['Accept' => 'application/json']);
            $response->assertCreated()->assertJsonPath('content.mime_type', 'audio/ogg; codecs=opus');
            $response->assertJsonPath('content.metadata.conversion_passes', 2);
            $content = StatusContent::query()->findOrFail($response->json('content.id'));
            $this->assertGreaterThanOrEqual(2, $content->metadata['seconds']);

            $probe = new Process([
                $ffprobe, '-v', 'error', '-select_streams', 'a:0',
                '-show_entries', 'stream=codec_name,sample_rate,channels,start_time:stream_tags',
                '-of', 'json', Storage::disk('public')->path($content->file_path),
            ]);
            $probe->mustRun();
            $stream = json_decode($probe->getOutput(), true)['streams'][0];
            $this->assertSame('opus', $stream['codec_name']);
            $this->assertSame('48000', $stream['sample_rate']);
            $this->assertSame(1, $stream['channels']);
            $this->assertGreaterThanOrEqual(0, (float) ($stream['start_time'] ?? -1));
            $this->assertArrayNotHasKey('language', $stream['tags'] ?? []);

            Http::fake(['*/status/voice' => Http::response(['messageId' => 'WEBM1'], 201)]);
            $this->postJson('/api/v1/whatsapp-sessions/'.$session->id.'/status/send-voice', [
                'content_id' => $content->id,
            ])->assertCreated();
            Http::assertSent(fn ($request) => str_ends_with($request->url(), '/status/voice')
                && $request['seconds'] === $content->metadata['seconds']);
            $this->assertSame($content->metadata['seconds'],
                app(\App\Services\StatusSchedulerService::class)->buildPayload($content)['seconds']);
        } finally {
            @unlink($source);
        }
    }

    public function test_too_short_microphone_recording_is_rejected(): void
    {
        $ffmpeg = (new ExecutableFinder())->find('ffmpeg');
        $ffprobe = (new ExecutableFinder())->find('ffprobe');
        if (!$ffmpeg || !$ffprobe) {
            $this->markTestSkipped('ffmpeg and ffprobe are required for this test.');
        }

        Storage::fake('public');
        $source = tempnam(sys_get_temp_dir(), 'short-voice-');
        try {
            (new Process([
                $ffmpeg, '-hide_banner', '-loglevel', 'error', '-y',
                '-f', 'lavfi', '-i', 'sine=frequency=440:sample_rate=48000',
                '-t', '0.1', '-c:a', 'libopus', '-f', 'webm', $source,
            ]))->mustRun();
            $this->actingAs(User::factory()->create());
            $this->post('/api/v1/status-contents', [
                'type' => 'audio',
                'file' => new UploadedFile($source, 'recording.webm', 'audio/webm', null, true),
            ], ['Accept' => 'application/json'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('file');
            $this->assertDatabaseCount('status_contents', 0);
        } finally {
            @unlink($source);
        }
    }
}
