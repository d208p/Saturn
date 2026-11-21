<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // Login (web)
    // ------------------------------------------------------------------

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_login_requires_email_and_password(): void
    {
        $response = $this->post('/login', []);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email', 'password']);
    }

    // ------------------------------------------------------------------
    // Login (JSON / API)
    // ------------------------------------------------------------------

    public function test_users_can_authenticate_via_json_and_receive_a_token(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response
            ->assertOk()
            ->assertJsonStructure(['user' => ['id', 'email'], 'token'])
            ->assertJsonPath('user.id', $user->id);

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'tokenable_type' => User::class,
            'name' => 'auth_token',
        ]);
    }

    public function test_json_login_revokes_previous_tokens(): void
    {
        $user = User::factory()->create();
        $oldToken = $user->createToken('old_device');

        $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $oldToken->accessToken->id,
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_json_login_fails_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    // ------------------------------------------------------------------
    // Login with two-factor authentication enabled
    // ------------------------------------------------------------------

    public function test_user_with_two_factor_enabled_is_redirected_to_challenge_and_logged_out(): void
    {
        $user = $this->userWithConfirmedTwoFactor();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('two-factor.login'));
        $response->assertSessionHas('login.id', $user->id);
    }

    public function test_user_with_two_factor_enabled_gets_json_flag_and_no_token(): void
    {
        $user = $this->userWithConfirmedTwoFactor();

        $response = $this->postJson('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response
            ->assertOk()
            ->assertExactJson(['two_factor' => true]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_user_with_unconfirmed_two_factor_logs_in_normally(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => encrypt('SOMESECRET'),
            'two_factor_confirmed_at' => null,
        ])->save();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    // ------------------------------------------------------------------
    // Logout
    // ------------------------------------------------------------------

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_users_can_logout_via_json(): void
    {
        $user = User::factory()->create();

        // Sanctum::actingAs mocks the current access token, so we can only
        // assert the response here (not the DB row).
        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/logout');

        $response
            ->assertOk()
            ->assertJson(['message' => 'Logged out successfully.']);
    }

    // ------------------------------------------------------------------

    private function userWithConfirmedTwoFactor(): User
    {
        $user = User::factory()->create();

        $user->forceFill([
            'two_factor_secret' => encrypt('SOMESECRET'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code-1', 'code-2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user;
    }
}