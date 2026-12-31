<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HadithSourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_use_external_hadith_source(): void
    {
        Http::fake();
        $this->getJson('/api/v1/hadith-source/search?phrase=ذكر')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/hadith-source/search?phrase=ذكر')->assertForbidden();
        $this->getJson('/api/v1/hadith-source/4560')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_admin_can_search_and_open_hadith_with_grade_and_source(): void
    {
        Http::fake([
            'hadeethenc.com/api/v1/hadeeths/search/*' => Http::response([
                ['id' => '4560', 'title' => 'النية', 'hadith_text' => 'النص', 'hadith_text_highlights' => '<mark>النص</mark>'],
            ]),
            'hadeethenc.com/api/v1/hadeeths/one/*' => Http::response([
                'id' => '4560', 'title' => 'النية', 'hadeeth' => 'النص الكامل',
                'grade' => 'صحيح', 'attribution' => 'متفق عليه', 'reference' => 'صحيح البخاري',
            ]),
        ]);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->actingAs($admin);

        $this->getJson('/api/v1/hadith-source/search?phrase=النية')->assertOk()
            ->assertJsonPath('hadiths.0.id', '4560')
            ->assertJsonMissing(['hadith_text_highlights' => '<mark>النص</mark>']);
        $this->getJson('/api/v1/hadith-source/4560')->assertOk()
            ->assertJsonPath('hadith.grade', 'صحيح')
            ->assertJsonPath('hadith.text', 'النص الكامل')
            ->assertJsonPath('hadith.source_url', 'https://hadeethenc.com/ar/browse/hadith/4560');

        Http::assertSent(fn ($request) => $request->url() === 'https://hadeethenc.com/api/v1/hadeeths/one/?id=4560&language=ar');
    }

    public function test_invalid_ids_and_upstream_errors_are_handled(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $this->getJson('/api/v1/hadith-source/not-a-number')->assertUnprocessable();

        Http::fake(['hadeethenc.com/*' => Http::response('upstream error', 500)]);
        $this->getJson('/api/v1/hadith-source/search?phrase=النية')->assertStatus(502);
        $this->getJson('/api/v1/hadith-source/4560')->assertStatus(502);
    }

    public function test_admin_can_save_generated_image_in_public_library(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->actingAs($admin);

        $content = $this->post('/api/v1/status-contents', [
            'type' => 'image',
            'title' => 'حديث',
            'caption' => 'المصدر: HadeethEnc.com',
            'visibility' => 'public',
            'file' => UploadedFile::fake()->image('hadith.png', 1080, 1920),
            'metadata' => [
                'content_kind' => 'hadith', 'source_name' => 'HadeethEnc.com',
                'source_id' => '4560', 'source_text' => 'النص الكامل', 'grade' => 'صحيح',
            ],
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('content.visibility', 'public')
            ->assertJsonPath('content.metadata.source_id', '4560')->json('content');

        Storage::disk('public')->assertExists($content['file_path']);
        $this->assertSame('image/png', $content['mime_type']);
    }
}
