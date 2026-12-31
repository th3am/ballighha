<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_requires_current_password_and_revokes_all_tokens(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);
        $first = $user->createToken('first')->plainTextToken;
        $second = $user->createToken('second')->plainTextToken;
        $endpoint = '/api/v1/auth/password';
        $headers = ['Authorization' => 'Bearer '.$first];

        $this->patchJson($endpoint, [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ], $headers)->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->patchJson($endpoint, [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'not-the-same',
        ], $headers)->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->patchJson($endpoint, [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ], $headers)->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$first])->assertUnauthorized();
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$second])->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'old-password'])
            ->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'new-password'])
            ->assertOk()->assertJsonStructure(['token']);
    }
}
