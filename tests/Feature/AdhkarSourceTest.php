<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdhkarSourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_browse_adhkar(): void
    {
        Http::fake();
        $this->getJson('/api/v1/adhkar-source/categories')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson('/api/v1/adhkar-source/categories')->assertForbidden();
        $this->getJson('/api/v1/adhkar-source/items?category=أذكار الصباح')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_admin_can_browse_external_categories_and_items(): void
    {
        Http::fake(['raw.githubusercontent.com/ModatherAli/open-azkar/*' => Http::response([
            'أذكار الصباح' => [
                ['id' => 'athkar#1.1', 'text' => 'النص الكامل', 'counter' => 3],
            ],
        ])]);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        $this->actingAs($admin);

        $this->getJson('/api/v1/adhkar-source/categories')->assertOk()
            ->assertJsonPath('categories.0.name', 'أذكار الصباح')
            ->assertJsonPath('categories.0.count', 1);
        $this->getJson('/api/v1/adhkar-source/items?category=أذكار الصباح')->assertOk()
            ->assertJsonPath('items.0.id', 'athkar#1.1')
            ->assertJsonPath('items.0.counter', 3)
            ->assertJsonPath('items.0.text', 'النص الكامل');
        $this->getJson('/api/v1/adhkar-source/items?category=غير موجود')->assertNotFound();
        Http::assertSentCount(1);
    }

    public function test_bad_dataset_is_not_returned_as_adhkar(): void
    {
        Http::fake(['raw.githubusercontent.com/ModatherAli/open-azkar/*' => Http::response('not json', 500)]);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $this->getJson('/api/v1/adhkar-source/categories')->assertStatus(502);
    }
}
