<?php

namespace Tests\Feature;

use App\Models\StatusCategory;
use App\Models\StatusContent;
use App\Models\User;
use App\Models\WhatsappSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_saves_a_valid_timezone(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ahmed',
            'email' => 'ahmed@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'timezone' => 'Africa/Cairo',
        ])->assertCreated()->assertJsonPath('user.timezone', 'Africa/Cairo');

        $this->assertDatabaseHas('users', ['email' => 'ahmed@example.com', 'timezone' => 'Africa/Cairo']);
    }

    public function test_timezone_can_be_changed_and_new_schedules_use_it(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->patchJson('/api/v1/auth/timezone', ['timezone' => 'Not/AZone'])
            ->assertUnprocessable()->assertJsonValidationErrors('timezone');
        $this->patchJson('/api/v1/auth/timezone', ['timezone' => 'Asia/Riyadh'])
            ->assertOk()->assertJsonPath('user.timezone', 'Asia/Riyadh');

        $session = WhatsappSession::query()->create([
            'user_id' => $user->id,
            'gateway_session_id' => 'u'.$user->id.'-201234567890',
            'whatsapp_number' => '201234567890',
            'name' => '201234567890',
            'status' => 'ready',
        ]);
        $folder = StatusCategory::query()->create(['name' => 'أذكار', 'slug' => 'azkar', 'is_active' => true]);
        StatusContent::query()->create([
            'user_id' => $user->id, 'status_category_id' => $folder->id,
            'visibility' => 'private', 'type' => 'text', 'body' => 'ذكر', 'is_active' => true,
        ]);

        $this->postJson('/api/v1/status-schedules/simple', [
            'whatsapp_session_id' => $session->id,
            'category_id' => $folder->id,
            'days' => ['saturday'],
            'time' => '09:00',
            'order' => 'random',
        ])->assertCreated()->assertJsonPath('schedule.timezone', 'Asia/Riyadh');

        $this->patchJson('/api/v1/auth/timezone', ['timezone' => 'Africa/Cairo'])->assertOk();
        $this->assertDatabaseHas('status_schedules', ['timezone' => 'Asia/Riyadh']);
    }
}
