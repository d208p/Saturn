<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\EmailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Covers App\Http\Controllers\Auth\ForgotPasswordController (custom, view-based flow
 * using EmailService and the password_reset_tokens table).
 *
 * Route names assumed:
 *   password.request  GET   -> showLinkRequestForm
 *   password.email    POST  -> sendResetLinkEmail
 *   password.reset    GET   -> showResetForm   (/reset-password/{token})
 *   password.update   POST  -> resetPassword
 *   login             GET
 *
 * These URIs overlap with the Breeze controllers tested in PasswordResetTest;
 * only keep the file that matches the routes you actually register.
 */
class ForgotPasswordControllerTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // Forms
    // ------------------------------------------------------------------

    public function test_link_request_form_is_displayed(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertViewIs('auth.forgot-pass');
    }

    public function test_reset_form_is_displayed_with_token_and_email(): void
    {
        $response = $this->get(route('password.reset', [
            'token' => 'abc123',
            'email' => 'user@example.com',
        ]));

        $response
            ->assertOk()
            ->assertViewIs('auth.reset-pass')
            ->assertViewHas('token', 'abc123')
            ->assertViewHas('email', 'user@example.com');
    }

    // ------------------------------------------------------------------
    // sendResetLinkEmail
    // ------------------------------------------------------------------

    public function test_reset_link_email_is_sent_and_a_hashed_token_is_stored(): void
    {
        $user = User::factory()->create();
        $resetUrl = null;

        $this->mock(EmailService::class, function (MockInterface $mock) use ($user, &$resetUrl) {
            $mock->shouldReceive('sendTransactionalEmail')
                ->once()
                ->withArgs(function ($to, $subject, $view, $data) use ($user, &$resetUrl) {
                    $resetUrl = $data['resetUrl'];

                    return $to->is($user)
                        && $subject === 'Reset Your Saturn Account Password'
                        && $view === 'emails.reset-password'
                        && $data['userName'] === $user->name;
                });
        });

        $response = $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', 'We have sent a password reset link to your email address.');

        // The mailed URL contains the plain token, the DB only the hash.
        $plainToken = Str::afterLast(parse_url($resetUrl, PHP_URL_PATH), '/');
        $this->assertStringContainsString(urlencode($user->email), $resetUrl);

        $record = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $this->assertNotNull($record);
        $this->assertNotSame($plainToken, $record->token);
        $this->assertTrue(Hash::check($plainToken, $record->token));
    }

    public function test_requesting_a_link_twice_keeps_a_single_token_row(): void
    {
        $user = User::factory()->create();

        $this->mock(EmailService::class, function (MockInterface $mock) {
            $mock->shouldReceive('sendTransactionalEmail')->twice();
        });

        $this->post(route('password.email'), ['email' => $user->email]);
        $this->post(route('password.email'), ['email' => $user->email]);

        $this->assertSame(1, DB::table('password_reset_tokens')->where('email', $user->email)->count());
    }

    public function test_reset_link_is_not_sent_for_unknown_email(): void
    {
        $this->mock(EmailService::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('sendTransactionalEmail');
        });

        $response = $this->post(route('password.email'), ['email' => 'nobody@example.com']);

        $response->assertSessionHasErrors([
            'email' => 'We could not find a Saturn account associated with that email address.',
        ]);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_reset_link_request_validates_the_email(): void
    {
        $this->post(route('password.email'), [])->assertSessionHasErrors('email');
        $this->post(route('password.email'), ['email' => 'not-an-email'])->assertSessionHasErrors('email');
    }

    // ------------------------------------------------------------------
    // resetPassword
    // ------------------------------------------------------------------

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $this->storeToken($user->email, 'plain-token');

        $response = $this->post(route('password.update'), $this->resetPayload($user, 'plain-token'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', 'Your password has been reset successfully! You can now log in.');
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_fails_with_a_wrong_token(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;
        $this->storeToken($user->email, 'plain-token');

        $response = $this->post(route('password.update'), $this->resetPayload($user, 'wrong-token'));

        $response->assertSessionHasErrors(['email' => 'This password reset token is invalid or has expired.']);
        $this->assertSame($oldHash, $user->fresh()->password);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_fails_when_no_token_was_requested(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;

        $response = $this->post(route('password.update'), $this->resetPayload($user, 'any-token'));

        $response->assertSessionHasErrors(['email' => 'This password reset token is invalid or has expired.']);
        $this->assertSame($oldHash, $user->fresh()->password);
    }

    public function test_reset_fails_and_deletes_the_token_when_it_is_expired(): void
    {
        $user = User::factory()->create();
        $oldHash = $user->password;
        $this->storeToken($user->email, 'plain-token', now()->subMinutes(61));

        $response = $this->post(route('password.update'), $this->resetPayload($user, 'plain-token'));

        $response->assertSessionHasErrors(['email' => 'This password reset link has expired.']);
        $this->assertSame($oldHash, $user->fresh()->password);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_token_that_is_just_inside_the_window_is_still_valid(): void
    {
        $user = User::factory()->create();
        $this->storeToken($user->email, 'plain-token', now()->subMinutes(59));

        $this->post(route('password.update'), $this->resetPayload($user, 'plain-token'))
            ->assertRedirect(route('login'));
    }

    public function test_token_cannot_be_used_twice(): void
    {
        $user = User::factory()->create();
        $this->storeToken($user->email, 'plain-token');

        $this->post(route('password.update'), $this->resetPayload($user, 'plain-token'))
            ->assertRedirect(route('login'));

        $this->post(route('password.update'), $this->resetPayload($user, 'plain-token'))
            ->assertSessionHasErrors('email');
    }

    public function test_reset_validates_the_payload(): void
    {
        $user = User::factory()->create();
        $this->storeToken($user->email, 'plain-token');

        $this->post(route('password.update'), [])
            ->assertSessionHasErrors(['token', 'email', 'password']);

        $this->post(route('password.update'), $this->resetPayload($user, 'plain-token', ['email' => 'nobody@example.com']))
            ->assertSessionHasErrors('email');

        $this->post(route('password.update'), $this->resetPayload($user, 'plain-token', ['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');

        $this->post(route('password.update'), $this->resetPayload($user, 'plain-token', ['password_confirmation' => 'mismatch']))
            ->assertSessionHasErrors('password');
    }

    // ------------------------------------------------------------------

    private function storeToken(string $email, string $plainToken, $createdAt = null): void
    {
        DB::table('password_reset_tokens')->insert([
            'email' => $email,
            'token' => Hash::make($plainToken),
            'created_at' => $createdAt ?? now(),
        ]);
    }

    private function resetPayload(User $user, string $token, array $overrides = []): array
    {
        return array_merge([
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ], $overrides);
    }
}