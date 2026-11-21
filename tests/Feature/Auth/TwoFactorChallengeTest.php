<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorChallengeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * URI that AuthenticatedSessionController@verifyTwoFactor is bound to.
     * Adjust if your route is different.
     */
    private const CHALLENGE_URI = '/two-factor-challenge';

    private const RECOVERY_CODES = ['recovery-code-1', 'recovery-code-2'];

    public function test_challenge_redirects_to_login_when_there_is_no_pending_login(): void
    {
        $response = $this->post(self::CHALLENGE_URI, ['code' => '123456']);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_challenge_returns_404_when_pending_user_does_not_exist(): void
    {
        $response = $this
            ->withSession(['login.id' => 999999])
            ->post(self::CHALLENGE_URI, ['code' => '123456']);

        $response->assertNotFound();
        $this->assertGuest();
    }

    // ------------------------------------------------------------------
    // TOTP code
    // ------------------------------------------------------------------

    public function test_user_can_complete_login_with_a_valid_totp_code(): void
    {
        [$user, $secret] = $this->userWithTwoFactor();

        $response = $this
            ->withSession(['login.id' => $user->id])
            ->post(self::CHALLENGE_URI, [
                'code' => app('pragmarx.google2fa')->getCurrentOtp($secret),
            ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $response->assertSessionMissing('login.id');
    }

    public function test_invalid_totp_code_is_rejected(): void
    {
        [$user, $secret] = $this->userWithTwoFactor();

        $response = $this
            ->withSession(['login.id' => $user->id])
            ->post(self::CHALLENGE_URI, [
                'code' => $this->wrongCode($secret),
            ]);

        $response->assertSessionHasErrors(['code' => 'Invalid authentication code.']);
        $this->assertGuest();
        $response->assertSessionHas('login.id', $user->id);
    }

    public function test_code_is_required_when_no_recovery_code_is_given(): void
    {
        [$user] = $this->userWithTwoFactor();

        $response = $this
            ->withSession(['login.id' => $user->id])
            ->post(self::CHALLENGE_URI, []);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_code_must_be_exactly_six_digits(): void
    {
        [$user] = $this->userWithTwoFactor();

        foreach (['12345', '1234567', 'abcdef'] as $invalid) {
            $response = $this
                ->withSession(['login.id' => $user->id])
                ->post(self::CHALLENGE_URI, ['code' => $invalid]);

            $response->assertSessionHasErrors('code');
        }

        $this->assertGuest();
    }

    // ------------------------------------------------------------------
    // Recovery codes
    // ------------------------------------------------------------------

    public function test_user_can_complete_login_with_a_valid_recovery_code(): void
    {
        [$user] = $this->userWithTwoFactor();

        $response = $this
            ->withSession(['login.id' => $user->id])
            ->post(self::CHALLENGE_URI, ['recovery_code' => 'recovery-code-1']);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $response->assertSessionMissing('login.id');
    }

    public function test_used_recovery_code_is_consumed(): void
    {
        [$user] = $this->userWithTwoFactor();

        $this
            ->withSession(['login.id' => $user->id])
            ->post(self::CHALLENGE_URI, ['recovery_code' => 'recovery-code-1']);

        $remaining = json_decode(decrypt($user->fresh()->two_factor_recovery_codes), true);

        $this->assertSame(['recovery-code-2'], $remaining);
    }

    public function test_recovery_code_cannot_be_reused(): void
    {
        [$user] = $this->userWithTwoFactor();

        $this
            ->withSession(['login.id' => $user->id])
            ->post(self::CHALLENGE_URI, ['recovery_code' => 'recovery-code-1'])
            ->assertRedirect(route('dashboard'));

        // The test app instance keeps the guard's user between requests, so the
        // second request would look authenticated. Reset it to simulate a new browser.
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $response = $this
            ->withSession(['login.id' => $user->id])
            ->post(self::CHALLENGE_URI, ['recovery_code' => 'recovery-code-1']);

        $response->assertSessionHasErrors(['recovery_code' => 'Invalid recovery code.']);
    }

    public function test_invalid_recovery_code_is_rejected_and_codes_are_untouched(): void
    {
        [$user] = $this->userWithTwoFactor();

        $response = $this
            ->withSession(['login.id' => $user->id])
            ->post(self::CHALLENGE_URI, ['recovery_code' => 'not-a-real-code']);

        $response->assertSessionHasErrors(['recovery_code' => 'Invalid recovery code.']);
        $this->assertGuest();

        $codes = json_decode(decrypt($user->fresh()->two_factor_recovery_codes), true);
        $this->assertSame(self::RECOVERY_CODES, $codes);
    }

    // ------------------------------------------------------------------

    /**
     * @return array{0: User, 1: string} the user and its plain TOTP secret
     */
    private function userWithTwoFactor(): array
    {
        $secret = app('pragmarx.google2fa')->generateSecretKey();

        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode(self::RECOVERY_CODES)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return [$user, $secret];
    }

    private function wrongCode(string $secret): string
    {
        $current = app('pragmarx.google2fa')->getCurrentOtp($secret);

        return $current === '000000' ? '111111' : '000000';
    }
}