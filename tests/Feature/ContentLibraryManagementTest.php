<?php

namespace Tests\Feature;

use App\Models\StatusCategory;
use App\Models\StatusContent;
use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ContentLibraryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_video_caption_can_be_edited_or_cleared_by_its_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $video = StatusContent::query()->create([
            'user_id' => $owner->id,
            'type' => StatusContent::TYPE_VIDEO,
            'visibility' => StatusContent::VISIBILITY_PRIVATE,
            'file_path' => 'status-content/video/example.mp4',
            'mime_type' => 'video/mp4',
            'caption' => null,
            'is_active' => true,
        ]);

        $this->actingAs($owner);
        $this->patchJson('/api/v1/status-contents/'.$video->id, ['caption' => 'كابشن الفيديو'])
            ->assertOk()->assertJsonPath('content.caption', 'كابشن الفيديو');
        $this->patchJson('/api/v1/status-contents/'.$video->id, ['caption' => null])
            ->assertOk()->assertJsonPath('content.caption', null);

        $this->actingAs($other);
        $this->patchJson('/api/v1/status-contents/'.$video->id, ['caption' => 'تعديل غير مصرح'])
            ->assertNotFound();
        $this->assertNull($video->fresh()->caption);
    }

    public function test_personal_folders_can_be_renamed_nested_and_moved_to_root(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $parent = $this->postJson('/api/v1/status-categories', ['name' => 'أذكار'])
            ->assertCreated()->assertJsonPath('category.user_id', $user->id)->json('category.id');
        $child = $this->postJson('/api/v1/status-categories', ['name' => 'صباح'])
            ->assertCreated()->json('category.id');

        $this->patchJson('/api/v1/status-categories/'.$child, ['name' => 'أذكار الصباح', 'parent_id' => $parent])
            ->assertOk()->assertJsonPath('category.parent_id', $parent)
            ->assertJsonPath('category.name', 'أذكار الصباح');
        $this->patchJson('/api/v1/status-categories/'.$parent, ['parent_id' => $child])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->patchJson('/api/v1/status-categories/'.$child, ['parent_id' => null])
            ->assertOk()->assertJsonPath('category.parent_id', null);
    }

    public function test_folder_and_content_moves_respect_ownership_and_nonempty_folders_are_not_deleted(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $shared = StatusCategory::query()->create(['name' => 'عام', 'slug' => 'shared', 'is_active' => true]);
        $this->actingAs($user);
        $own = $this->postJson('/api/v1/status-categories', ['name' => 'خاص'])->assertCreated()->json('category.id');

        $this->postJson('/api/v1/status-categories', ['name' => 'خطأ', 'parent_id' => $shared->id])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->patchJson('/api/v1/status-categories/'.$shared->id, ['name' => 'تعديل'])->assertNotFound();
        $this->deleteJson('/api/v1/status-categories/'.$shared->id)->assertNotFound();

        $content = $this->postJson('/api/v1/status-contents', [
            'type' => 'text', 'body' => 'ذكر', 'category_id' => $own,
        ])->assertCreated()->json('content.id');
        $this->deleteJson('/api/v1/status-categories/'.$own)->assertUnprocessable();
        $this->patchJson('/api/v1/status-contents/'.$content, ['category_id' => $shared->id])
            ->assertForbidden();
        $this->patchJson('/api/v1/status-contents/'.$content, ['category_id' => null])
            ->assertOk()->assertJsonPath('content.status_category_id', null);
        $this->deleteJson('/api/v1/status-categories/'.$own)->assertOk();

        $otherFolder = StatusCategory::query()->create([
            'user_id' => $other->id, 'name' => 'سري', 'slug' => 'secret', 'is_active' => true,
        ]);
        $this->getJson('/api/v1/status-categories/tree')->assertOk()
            ->assertDontSee('سري');
        $this->patchJson('/api/v1/status-contents/'.$content, ['category_id' => $otherFolder->id])->assertNotFound();
        $this->patchJson('/api/v1/status-categories/'.$otherFolder->id, ['name' => 'خطأ'])->assertNotFound();
        $this->getJson('/api/v1/status-categories/'.$otherFolder->id.'/contents')->assertNotFound();
    }

    public function test_test_media_is_published_without_creating_library_content(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $session = WhatsappSession::query()->create([
            'user_id' => $user->id,
            'gateway_session_id' => 'u'.$user->id.'-201234567890',
            'whatsapp_number' => '201234567890',
            'name' => '201234567890',
            'status' => 'ready',
        ]);
        $this->actingAs($user);
        $publishedPath = null;
        $shouldFail = false;
        Http::fake(function ($request) use (&$publishedPath, &$shouldFail) {
            if ($shouldFail) return Http::response(['error' => 'unavailable'], 503);
            $this->assertSame('privacy', $request['audience']);
            $this->assertSame('image/jpeg', $request['mimetype']);
            $publishedPath = parse_url($request['image']['url'], PHP_URL_PATH);
            $this->assertStringStartsWith('/storage/temporary-status-media/', $publishedPath);
            Storage::disk('public')->assertExists(substr($publishedPath, strlen('/storage/')));
            return Http::response(['messageId' => 'TEST1'], 201);
        });

        $this->post('/api/v1/whatsapp-sessions/'.$session->id.'/status/send-test-media', [
            'type' => 'image',
            'file' => UploadedFile::fake()->image('test.jpg'),
            'caption' => 'Test',
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('messageId', 'TEST1');

        $this->assertDatabaseCount('status_contents', 0);
        $this->assertNotNull($publishedPath);
        Storage::disk('public')->assertMissing(substr($publishedPath, strlen('/storage/')));

        $shouldFail = true;
        $this->post('/api/v1/whatsapp-sessions/'.$session->id.'/status/send-test-media', [
            'type' => 'image', 'file' => UploadedFile::fake()->image('retry.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(503);
        $this->assertDatabaseCount('status_contents', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('temporary-status-media'));

        $this->post('/api/v1/whatsapp-sessions/'.$session->id.'/status/send-test-media', [
            'type' => 'image', 'file' => UploadedFile::fake()->create('fake.txt', 1, 'text/plain'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('status_contents', 0);
    }

    public function test_admin_can_manage_shared_folders_without_exposing_personal_folders(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'is_admin' => true])->save();
        $other = User::factory()->create();
        $personal = StatusCategory::query()->create([
            'user_id' => $other->id, 'name' => 'خاص', 'slug' => 'other-private', 'is_active' => true,
        ]);
        $this->actingAs($admin);
        $this->getJson('/api/v1/auth/me')->assertOk()
            ->assertJsonPath('user.role', User::ROLE_ADMIN)
            ->assertJsonPath('user.is_admin', true);

        $shared = $this->postJson('/api/v1/status-categories', ['name' => 'مشترك'])
            ->assertCreated()->assertJsonPath('category.user_id', null)->json('category.id');
        $this->patchJson('/api/v1/status-categories/'.$shared, ['name' => 'محتوى مشترك'])
            ->assertOk()->assertJsonPath('category.name', 'محتوى مشترك');
        $this->getJson('/api/v1/status-categories/tree')->assertOk()->assertDontSee('other-private');
        $this->patchJson('/api/v1/status-categories/'.$personal->id, ['name' => 'خطأ'])->assertNotFound();
        $this->deleteJson('/api/v1/status-categories/'.$shared)->assertOk();
    }

    public function test_only_admin_can_write_or_modify_content_in_protected_folders(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN, 'is_admin' => true])->save();
        $user = User::factory()->create();
        $protected = StatusCategory::query()->create([
            'name' => 'المحتوى الأساسي', 'slug' => 'protected-content', 'is_active' => true,
        ]);

        $this->actingAs($user);
        $this->postJson('/api/v1/status-contents', [
            'type' => 'text', 'body' => 'غير مسموح', 'category_id' => $protected->id,
        ])->assertForbidden();

        $personal = $this->postJson('/api/v1/status-categories', ['name' => 'فولدري'])
            ->assertCreated()->json('category.id');
        $personalContent = $this->postJson('/api/v1/status-contents', [
            'type' => 'text', 'body' => 'محتوى شخصي', 'category_id' => $personal,
        ])->assertCreated()->json('content.id');
        $this->patchJson('/api/v1/status-contents/'.$personalContent, ['category_id' => $protected->id])
            ->assertForbidden();

        $this->actingAs($admin);
        $protectedContent = $this->postJson('/api/v1/status-contents', [
            'type' => 'text', 'body' => 'محتوى أساسي', 'category_id' => $protected->id,
            'visibility' => 'private',
        ])->assertCreated()
            ->assertJsonPath('content.visibility', 'public')
            ->json('content.id');

        $this->actingAs($user);
        $this->getJson('/api/v1/status-contents?category_id='.$protected->id)
            ->assertOk()->assertJsonFragment(['id' => $protectedContent, 'body' => 'محتوى أساسي']);
        $this->patchJson('/api/v1/status-contents/'.$protectedContent, ['body' => 'تعديل'])
            ->assertForbidden();
        $this->deleteJson('/api/v1/status-contents/'.$protectedContent)
            ->assertForbidden();
    }

    public function test_deleting_an_account_does_not_turn_private_folders_into_shared_folders(): void
    {
        $user = User::factory()->create();
        $folder = StatusCategory::query()->create([
            'user_id' => $user->id, 'name' => 'شخصي', 'slug' => 'personal-delete-test', 'is_active' => true,
        ]);

        $user->delete();

        $this->assertDatabaseMissing('status_categories', ['id' => $folder->id]);
    }

    public function test_temporary_microphone_audio_is_normalized_and_removed(): void
    {
        $ffmpeg = (new ExecutableFinder())->find('ffmpeg');
        if (!$ffmpeg) $this->markTestSkipped('ffmpeg is required for audio conversion.');

        Storage::fake('public');
        $source = tempnam(sys_get_temp_dir(), 'temporary-voice-');
        try {
            (new Process([$ffmpeg, '-hide_banner', '-loglevel', 'error', '-y', '-f', 'lavfi',
                '-i', 'sine=frequency=440:sample_rate=48000', '-t', '2', '-c:a', 'libopus', '-f', 'webm', $source]))->mustRun();
            $user = User::factory()->create();
            $session = WhatsappSession::query()->create([
                'user_id' => $user->id,
                'gateway_session_id' => 'u'.$user->id.'-201234567890',
                'whatsapp_number' => '201234567890',
                'name' => '201234567890',
                'status' => 'ready',
            ]);
            $this->actingAs($user);
            Http::fake(function ($request) {
                $this->assertStringEndsWith('/status/voice', $request->url());
                $this->assertSame('audio/ogg; codecs=opus', $request['mimetype']);
                $this->assertGreaterThanOrEqual(2, $request['seconds']);
                $this->assertSame('#234567', $request['backgroundColor']);
                return Http::response(['messageId' => 'VOICE-TEST'], 201);
            });

            $this->post('/api/v1/whatsapp-sessions/'.$session->id.'/status/send-test-media', [
                'type' => 'audio', 'recorded' => '1', 'backgroundColor' => '#234567',
                'file' => new UploadedFile($source, 'recording.webm', 'audio/webm', null, true),
            ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('messageId', 'VOICE-TEST');
            $this->assertDatabaseCount('status_contents', 0);
            $this->assertSame([], Storage::disk('public')->allFiles('temporary-status-media'));
        } finally {
            @unlink($source);
        }
    }
}
