<?php

namespace Tests\Feature;

use App\Models\ReligiousSource;
use App\Models\StatusCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReligiousSourceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => User::ROLE_ADMIN])->save();

        return $user;
    }

    public function test_only_admin_can_review_sources(): void
    {
        Http::fake();
        $this->getJson('/api/v1/quran-source/surahs')->assertUnauthorized();
        $this->getJson('/api/v1/religious-sources/lookup?kind=hadith&source_id=42')->assertUnauthorized();
        $this->postJson('/api/v1/religious-sources', ['kind' => 'hadith', 'source_id' => '42', 'reviewed' => true])->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/quran-source/surahs')->assertForbidden();
        $this->getJson('/api/v1/religious-sources')->assertForbidden();
        $this->getJson('/api/v1/religious-sources/lookup?kind=hadith&source_id=42')->assertForbidden();
        $this->postJson('/api/v1/religious-sources', ['kind' => 'hadith', 'source_id' => '42', 'reviewed' => true])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_hadith_is_saved_once_with_its_original_provenance_and_can_be_rendered_multiple_times(): void
    {
        Http::fake(['hadeethenc.com/*' => Http::response([
            'id' => '42', 'title' => 'عنوان الحديث', 'hadeeth' => 'النص الأصلي',
            'grade' => 'صحيح', 'attribution' => 'متفق عليه', 'reference' => 'المرجع الكامل',
        ])]);
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->postJson('/api/v1/religious-sources', ['kind' => 'hadith', 'source_id' => '42'])
            ->assertUnprocessable();
        $response = $this->postJson('/api/v1/religious-sources', ['kind' => 'hadith', 'source_id' => '42', 'reviewed' => true])
            ->assertCreated()->assertJsonPath('source.reference', 'المرجع الكامل');
        $id = $response->json('source.id');
        $this->postJson('/api/v1/religious-sources', ['kind' => 'hadith', 'source_id' => '42', 'reviewed' => true])
            ->assertOk()->assertJsonPath('source.id', $id);
        $this->assertDatabaseCount('religious_sources', 1);

        foreach (['sharit', 'tahriri'] as $template) {
            $this->post('/api/v1/status-contents', [
                'type' => 'image', 'title' => 'صورة حديث', 'visibility' => 'public',
                'religious_source_id' => $id,
                'metadata' => ['template_key' => $template, 'source_text' => 'نص مُزوّر'],
                'file' => UploadedFile::fake()->image('card.png', 1600, 900),
            ], ['Accept' => 'application/json'])->assertCreated()
                ->assertJsonPath('content.metadata.source_text', 'النص الأصلي')
                ->assertJsonPath('content.religious_source_id', $id);
        }
        $this->getJson('/api/v1/religious-sources')->assertOk()->assertJsonPath('data.0.renderings_count', 2);
        $this->assertSame('النص الأصلي', ReligiousSource::findOrFail($id)->text);
    }

    public function test_lookup_returns_exact_duplicate_and_recent_previews_without_fetching_upstream(): void
    {
        Storage::fake('public');
        Http::fake();
        $admin = $this->admin();
        $source = ReligiousSource::query()->create([
            'kind' => 'hadith', 'provider' => 'HadeethEnc', 'source_id' => '42',
            'title' => 'عنوان الحديث', 'text' => 'نص الحديث', 'grade' => 'صحيح',
            'reference' => 'مرجع', 'source_url' => 'https://hadeethenc.com/ar/browse/hadith/42',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $this->actingAs($admin);

        $this->getJson('/api/v1/religious-sources/lookup?kind=hadith&source_id=42')
            ->assertOk()->assertJsonPath('exists', true)
            ->assertJsonPath('source.renderings_count', 0)
            ->assertJsonCount(0, 'renderings');
        $this->getJson('/api/v1/religious-sources/lookup?kind=quran&source_id=42')
            ->assertOk()->assertJsonPath('exists', false);

        $this->post('/api/v1/status-contents', [
            'type' => 'image', 'title' => 'صورة حديث', 'caption' => 'عنوان الحديث',
            'visibility' => 'public', 'religious_source_id' => $source->id,
            'file' => UploadedFile::fake()->image('card.png', 1600, 900),
        ], ['Accept' => 'application/json'])->assertCreated();

        $duplicate = $this->getJson('/api/v1/religious-sources/lookup?kind=hadith&source_id=42')
            ->assertOk()->assertJsonPath('source.renderings_count', 1)
            ->assertJsonPath('renderings.0.type', 'image')
            ->assertJsonPath('renderings.0.caption', 'عنوان الحديث')
            ->assertJsonCount(1, 'renderings');
        $this->assertStringContainsString('/storage/', $duplicate->json('renderings.0.preview_url'));
        Http::assertNothingSent();
    }

    public function test_hadith_with_non_exact_sahih_grade_is_rejected(): void
    {
        Http::fake(['hadeethenc.com/*' => Http::response([
            'id' => '42', 'title' => 'حديث', 'hadeeth' => 'النص',
            'grade' => 'غير صحيح', 'attribution' => '', 'reference' => '',
        ])]);
        $this->actingAs($this->admin());
        $this->postJson('/api/v1/religious-sources', ['kind' => 'hadith', 'source_id' => '42', 'reviewed' => true])
            ->assertUnprocessable();
        $this->assertDatabaseCount('religious_sources', 0);
    }

    public function test_hadith_can_be_saved_as_text_with_its_citation(): void
    {
        $admin = $this->admin();
        $source = ReligiousSource::query()->create([
            'kind' => 'hadith', 'provider' => 'HadeethEnc', 'source_id' => '42',
            'title' => 'عنوان', 'text' => 'نص الحديث الأصلي', 'grade' => 'صحيح',
            'reference' => 'المرجع الكامل', 'source_url' => 'https://hadeethenc.com/ar/browse/hadith/42',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $this->actingAs($admin);

        $contentId = $this->postJson('/api/v1/status-contents', [
            'type' => 'text', 'title' => 'حديث نصي', 'visibility' => 'public',
            'religious_source_id' => $source->id,
        ])->assertCreated()
            ->assertJsonPath('content.body', "نص الحديث الأصلي\n\nالمرجع الكامل")
            ->assertJsonPath('content.caption', null)
            ->assertJsonPath('content.religious_source_id', $source->id)->json('content.id');

        $this->patchJson('/api/v1/status-contents/'.$contentId, ['body' => 'نص آخر'])->assertUnprocessable();
        $this->assertSame('نص الحديث الأصلي', $source->fresh()->text);
    }

    public function test_admin_can_save_image_and_text_together_from_one_reviewed_source(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $folder = StatusCategory::query()->create(['name' => 'أحاديث', 'slug' => 'hadith', 'is_active' => true]);
        $source = ReligiousSource::query()->create([
            'kind' => 'hadith', 'provider' => 'HadeethEnc', 'source_id' => '42',
            'title' => 'عنوان', 'text' => 'نص الحديث الأصلي', 'grade' => 'صحيح',
            'reference' => 'المرجع الكامل', 'source_url' => 'https://hadeethenc.com/ar/browse/hadith/42',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $this->actingAs($admin);

        $response = $this->post('/api/v1/status-contents/religious-pair', [
            'religious_source_id' => $source->id, 'category_id' => $folder->id,
            'visibility' => 'public', 'caption' => 'عنوان الحديث من HadeethEnc',
            'metadata' => ['template_key' => 'sharit'],
            'file' => UploadedFile::fake()->image('hadith.png', 1600, 900),
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('image.type', 'image')
            ->assertJsonPath('text.type', 'text')
            ->assertJsonPath('text.body', "نص الحديث الأصلي\n\nالمرجع الكامل")
            ->assertJsonPath('image.status_category_id', $folder->id)
            ->assertJsonPath('text.status_category_id', $folder->id)
            ->assertJsonPath('image.religious_source_id', $source->id)
            ->assertJsonPath('text.religious_source_id', $source->id)
            ->assertJsonPath('image.caption', 'عنوان الحديث من HadeethEnc')
            ->assertJsonPath('text.caption', 'عنوان الحديث من HadeethEnc');

        $this->assertDatabaseCount('status_contents', 2);
        Storage::disk('public')->assertExists($response->json('image.file_path'));
        $this->assertSame('sharit', $response->json('image.metadata.template_key'));
    }

    public function test_pair_rejects_long_text_before_storing_an_image(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $source = ReligiousSource::query()->create([
            'kind' => 'hadith', 'provider' => 'HadeethEnc', 'source_id' => '42',
            'title' => 'عنوان', 'text' => str_repeat('أ', 4096), 'grade' => 'صحيح',
            'reference' => 'مرجع', 'source_url' => 'https://hadeethenc.com/ar/browse/hadith/42',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $this->actingAs($admin);

        $this->post('/api/v1/status-contents/religious-pair', [
            'religious_source_id' => $source->id,
            'file' => UploadedFile::fake()->image('hadith.png'),
        ], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertDatabaseCount('status_contents', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_image_and_text_pair_can_be_saved_without_a_caption(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $source = ReligiousSource::query()->create([
            'kind' => 'hadith', 'provider' => 'HadeethEnc', 'source_id' => '43',
            'title' => 'عنوان', 'text' => 'نص الحديث', 'grade' => 'صحيح',
            'reference' => 'مرجع', 'source_url' => 'https://hadeethenc.com/ar/browse/hadith/43',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $this->actingAs($admin);

        $this->post('/api/v1/status-contents/religious-pair', [
            'religious_source_id' => $source->id,
            'file' => UploadedFile::fake()->image('hadith.png', 1600, 900),
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('image.caption', null)
            ->assertJsonPath('text.caption', null)
            ->assertJsonPath('text.body', "نص الحديث\n\nمرجع");
    }

    public function test_pair_requires_admin_and_a_valid_image_upload(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $source = ReligiousSource::query()->create([
            'kind' => 'hadith', 'provider' => 'HadeethEnc', 'source_id' => '42',
            'title' => 'عنوان', 'text' => 'نص الحديث', 'grade' => 'صحيح',
            'reference' => 'مرجع', 'source_url' => 'https://hadeethenc.com/ar/browse/hadith/42',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $this->actingAs(User::factory()->create());
        $this->post('/api/v1/status-contents/religious-pair', [
            'religious_source_id' => $source->id,
            'file' => UploadedFile::fake()->image('card.png'),
        ], ['Accept' => 'application/json'])->assertForbidden();

        $this->actingAs($admin);
        $this->post('/api/v1/status-contents/religious-pair', [
            'religious_source_id' => $source->id,
            'file' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
        ], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertDatabaseCount('status_contents', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_reviewed_image_can_be_saved_in_shared_nested_or_admin_private_folder(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $shared = StatusCategory::query()->create(['name' => 'أحاديث', 'slug' => 'hadith', 'is_active' => true]);
        $nested = StatusCategory::query()->create(['parent_id' => $shared->id, 'name' => 'الصباح', 'slug' => 'morning', 'is_active' => true]);
        $private = StatusCategory::query()->create(['user_id' => $admin->id, 'name' => 'مسودات', 'slug' => 'drafts', 'is_active' => true]);
        $source = ReligiousSource::query()->create([
            'kind' => 'quran', 'provider' => 'Al Quran Cloud', 'source_id' => '1:1',
            'title' => 'الفاتحة', 'text' => 'نص الآية', 'source_url' => 'https://api.alquran.cloud/v1/ayah/1:1/quran-uthmani',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $this->actingAs($admin);

        foreach ([[$nested, 'public'], [$private, 'private']] as [$folder, $visibility]) {
            $this->post('/api/v1/status-contents', [
                'type' => 'image', 'title' => 'آية', 'category_id' => $folder->id,
                'visibility' => $visibility, 'religious_source_id' => $source->id,
                'file' => UploadedFile::fake()->image('verse.png', 1080, 1080),
            ], ['Accept' => 'application/json'])->assertCreated()
                ->assertJsonPath('content.status_category_id', $folder->id)
                ->assertJsonPath('content.visibility', $visibility);
        }
    }

    public function test_quran_verse_is_verified_saved_and_available_without_fetching_again(): void
    {
        Http::fake(['api.alquran.cloud/v1/ayah/1:1/quran-uthmani' => Http::response(['data' => [
            'text' => 'بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ', 'numberInSurah' => 1,
            'surah' => ['number' => 1, 'name' => 'ٱلْفَاتِحَة', 'numberOfAyahs' => 7],
            'edition' => ['identifier' => 'quran-uthmani'],
        ]])]);
        $this->actingAs($this->admin());
        $this->getJson('/api/v1/quran-source/ayah/1/1')->assertOk()
            ->assertJsonPath('ayah.id', '1:1');
        $id = $this->postJson('/api/v1/religious-sources', [
            'kind' => 'quran', 'source_id' => '1:1', 'reviewed' => true,
        ])->assertCreated()->assertJsonPath('source.details.edition', 'quran-uthmani')->json('source.id');

        Http::fake();
        $this->getJson('/api/v1/religious-sources/'.$id)->assertOk()
            ->assertJsonPath('source.text', 'بِسْمِ ٱللَّهِ ٱلرَّحْمَٰنِ ٱلرَّحِيمِ');
        Http::assertNothingSent();
    }

    public function test_untrusted_or_mismatched_quran_response_is_not_saved(): void
    {
        Http::fake(['api.alquran.cloud/*' => Http::response(['data' => [
            'text' => 'wrong', 'numberInSurah' => 2, 'surah' => ['number' => 1, 'name' => 'الفاتحة'],
            'edition' => ['identifier' => 'quran-uthmani'],
        ]])]);
        $this->actingAs($this->admin());
        $this->postJson('/api/v1/religious-sources', [
            'kind' => 'quran', 'source_id' => '1:1', 'reviewed' => true,
        ])->assertStatus(502);
        $this->assertDatabaseCount('religious_sources', 0);
    }

    public function test_quran_range_keeps_each_original_verse_and_can_be_saved_as_text(): void
    {
        Http::fake(['api.alquran.cloud/v1/surah/1/quran-uthmani' => Http::response(['data' => [
            'number' => 1, 'name' => 'سُورَةُ ٱلْفَاتِحَةِ', 'numberOfAyahs' => 7,
            'edition' => ['identifier' => 'quran-uthmani'],
            'ayahs' => [
                ['numberInSurah' => 1, 'text' => 'الآية الأولى'],
                ['numberInSurah' => 2, 'text' => 'الآية الثانية'],
                ['numberInSurah' => 3, 'text' => 'الآية الثالثة'],
            ],
        ]])]);
        $this->actingAs($this->admin());
        $this->getJson('/api/v1/quran-source/range/1/1/3')->assertOk()
            ->assertJsonPath('passage.id', '1:1-3')
            ->assertJsonPath('passage.verses.1.text', 'الآية الثانية');
        $source = $this->postJson('/api/v1/religious-sources', [
            'kind' => 'quran', 'source_id' => '1:1-3', 'reviewed' => true,
        ])->assertCreated()->assertJsonPath('source.text', "الآية الأولى\nالآية الثانية\nالآية الثالثة")
            ->assertJsonPath('source.details.end_ayah', 3)->json('source');

        $this->postJson('/api/v1/status-contents', [
            'type' => 'text', 'title' => $source['title'], 'visibility' => 'public',
            'religious_source_id' => $source['id'], 'body' => 'نص مزور',
        ])->assertCreated()
            ->assertJsonPath('content.body', "الآية الأولى\nالآية الثانية\nالآية الثالثة\n\nسُورَةُ ٱلْفَاتِحَةِ · من الآية ١ إلى الآية ٣")
            ->assertJsonPath('content.metadata.source_text', "الآية الأولى\nالآية الثانية\nالآية الثالثة");
    }

    public function test_invalid_or_missing_range_verses_are_rejected(): void
    {
        Http::fake(['api.alquran.cloud/*' => Http::response(['data' => [
            'number' => 1, 'name' => 'الفاتحة', 'numberOfAyahs' => 7,
            'edition' => ['identifier' => 'quran-uthmani'],
            'ayahs' => [['numberInSurah' => 1, 'text' => 'الآية الأولى']],
        ]])]);
        $this->actingAs($this->admin());
        $this->getJson('/api/v1/quran-source/range/1/1/3')->assertStatus(502);
        $this->getJson('/api/v1/quran-source/range/1/3/1')->assertUnprocessable();
        $this->getJson('/api/v1/quran-source/range/1/1/21')->assertUnprocessable();
    }
}
