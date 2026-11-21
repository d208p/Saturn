<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\EmailService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Covers App\Http\Controllers\Auth\EmailVerificationController
 * (notice / send / verify) and EmailVerificationNotificationController.
 *
 * Route names assumed: verification.notice, verification.send, verification.verify.
 * Only ONE controller can own "verification.verify": if your routes point it at
 * VerifyEmailController instead, use VerifyEmailControllerTest and drop the
 * "verify" section below.
 */
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // notice
    // ------------------------------------------------------------------

    public function test_notice_page_is_shown_to_unverified_users(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->get(route('verification.notice'));

        $response->assertOk()->assertViewIs('auth.verify-email');
    }

    public function test_notice_redirects_verified_users_to_the_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('verification.notice'));

        $response->assertRedirect('/dashboard');
    }

    // ------------------------------------------------------------------
    // send (custom EmailService flow)
    // ------------------------------------------------------------------

    public function test_verification_email_is_sent_through_the_email_service(): void
    {
        $user = User::factory()->unverified()->create();

        $this->mock(EmailService::class, function (MockInterface $mock) use ($user) {
            $mock->shouldReceive('sendTransactionalEmail')
                ->once()
                ->withArgs(function ($to, $subject, $view, $data) use ($user) {
                    return $to->is($user)
                        && $subject === 'Verify Your Saturn Account Email'
                        && $view === 'emails.verify-email'
                        && $data['userName'] === $user->name
                        && str_contains($data['verificationUrl'], '/' . $user->id . '/' . sha1($user->email))
                        && str_contains($data['verificationUrl'], 'signature=')
                        && str_contains($data['verificationUrl'], 'expires=');
                });
        });

        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'));

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('status', 'verification-link-sent');
    }

    public function test_verification_email_is_not_sent_to_already_verified_users(): void
    {
        $user = User::factory()->create();

        $this->mock(EmailService::class, function (MockInterface $mock) {
            $mock->shouldNotReceive('sendTransactionalEmail');
        });

        $response = $this->actingAs($user)->post(route('verification.send'));

        $response->assertRedirect('/dashboard');
        $response->assertSessionMissing('status');
    }

    // ------------------------------------------------------------------
    // verify (custom controller)
    // ------------------------------------------------------------------

    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $response = $this->actingAs($user)->get($this->verificationUrl($user));

        Event::assertDispatched(Verified::class, fn (Verified $e) => $e->user->is($user));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect('/dashboard?verified=1');
    }

    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();

        Event::fake();

        $response = $this->actingAs($user)->get($this->verificationUrl($user, sha1('wrong-email')));

        $response->assertForbidden();
        Event::assertNotDispatched(Verified::class);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_already_verified_user_is_redirected_without_firing_verified_again(): void
    {
        $user = User::factory()->create();

        Event::fake();

        $response = $this->actingAs($user)->get($this->verificationUrl($user));

        Event::assertNotDispatched(Verified::class);
        $response->assertRedirect('/dashboard?verified=1');
    }

    public function test_verification_returns_404_for_unknown_user(): void
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => 999999, 'hash' => sha1('ghost@example.com')]
        );

        $this->actingAs(User::factory()->unverified()->create())
            ->get($url)
            ->assertNotFound();
    }

    // ------------------------------------------------------------------
    // EmailVerificationNotificationController
    // (default Breeze URI; adjust if yours differs)
    // ------------------------------------------------------------------

    // The unverified case is covered by test_verification_email_is_sent_through_the_email_service:
    // /email/verification-notification is served by EmailVerificationController::send in this app,
    // not by the Breeze notification controller.

    public function test_notification_controller_does_not_send_to_verified_users(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/email/verification-notification');

        Notification::assertNothingSent();
        $response->assertRedirect('/dashboard');
    }

    // ------------------------------------------------------------------

    private function verificationUrl(User $user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => $hash ?? sha1($user->email)]
        );
    }
}