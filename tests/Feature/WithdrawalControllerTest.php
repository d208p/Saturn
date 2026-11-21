<?php

namespace Tests\Feature\Dashboard;

use App\Http\Controllers\WithdrawalController;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Concerns\FakesStripe;
use Tests\Concerns\MarketTestHelpers;
use Tests\TestCase;

/**
 * Stripe is faked at the HTTP layer (see Tests\Concerns\FakesStripe) because the
 * controller instantiates StripeClient itself.
 *
 * KNOWN BUG (found while writing these tests): inside the "Reserve Saturn balance"
 * DB::transaction, WithdrawalController calls
 *     Cache::forget("dashboard:user:{$userId}:data");
 * but `Cache` is not imported and `$userId` is undefined, so every withdrawal that
 * gets past the balance check throws and is reported as "Withdrawal could not be
 * started". Fix: add `use Illuminate\Support\Facades\Cache;` and use $user->id.
 * The tests marked [needs fix] below fail until that is done.
 */
class WithdrawalControllerTest extends TestCase
{
    use RefreshDatabase, MarketTestHelpers, FakesStripe;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.stripe.secret' => 'sk_test_fake']);
    }

    protected function tearDown(): void
    {
        $this->resetStripeHttpClient();

        parent::tearDown();
    }

    // ------------------------------------------------------------------
    // show
    // ------------------------------------------------------------------

    public function test_page_renders_without_a_stripe_account(): void
    {
        $this->fakeStripe([]);
        $this->actingAs($this->user(['stripe_account_id' => null]));

        $this->callAction(WithdrawalController::class, 'show')
            ->assertOk()
            ->assertViewIs('dashboard.withdraw')
            ->assertViewHas('payoutsReady', false)
            ->assertViewHas('bankAccounts', []);

        $this->assertCount(0, $this->stripeCalls);
    }

    public function test_page_lists_bank_accounts_when_payouts_are_ready(): void
    {
        $this->fakeStripe($this->stripeOk([
            'GET /v1/accounts/acct_test/external_accounts' => [200, [
                'object' => 'list',
                'url' => '/v1/accounts/acct_test/external_accounts',
                'has_more' => false,
                'data' => [
                    ['id' => 'ba_1', 'object' => 'bank_account', 'bank_name' => 'BCR', 'last4' => '6789', 'currency' => 'ron', 'default_for_currency' => true],
                    ['id' => 'ba_2', 'object' => 'bank_account', 'bank_name' => null, 'last4' => '1111', 'currency' => 'eur', 'default_for_currency' => false],
                ],
            ]],
        ]));
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'show')
            ->assertOk()
            ->assertViewHas('payoutsReady', true)
            ->assertViewHas('bankAccounts', [
                ['id' => 'ba_1', 'bank_name' => 'BCR', 'last4' => '6789', 'currency' => 'RON', 'default_for_currency' => true],
                ['id' => 'ba_2', 'bank_name' => 'Bank account', 'last4' => '1111', 'currency' => 'EUR', 'default_for_currency' => false],
            ]);
    }

    public function test_page_hides_bank_accounts_when_the_account_is_not_active(): void
    {
        $this->fakeStripe($this->stripeOk(['GET /v2/core/accounts/acct_test' => $this->accountResponse('restricted')]));
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'show')
            ->assertOk()
            ->assertViewHas('payoutsReady', false)
            ->assertViewHas('bankAccounts', []);

        $this->assertCount(0, $this->stripeCallsTo('GET /v1/accounts/acct_test/external_accounts'));
    }

    public function test_page_still_renders_when_stripe_fails(): void
    {
        $this->fakeStripe(['GET /v2/core/accounts/acct_test' => $this->stripeError('Stripe is down', 500)]);
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'show')
            ->assertOk()
            ->assertViewHas('payoutsReady', false)
            ->assertViewHas('bankAccounts', []);
    }

    // ------------------------------------------------------------------
    // process: validation and pre-checks
    // ------------------------------------------------------------------

    public function test_guests_are_redirected_to_login(): void
    {
        $this->callAction(WithdrawalController::class, 'process', [], $this->payload())
            ->assertRedirect(route('login'));
    }

    public function test_amount_and_bank_account_are_validated(): void
    {
        $this->fakeStripe([]);
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'process', [], [])
            ->assertSessionHasErrors(['amount', 'external_account_id']);

        foreach (['abc', '9.99', '100000.01'] as $amount) {
            $this->callAction(WithdrawalController::class, 'process', [], $this->payload(['amount' => $amount]))
                ->assertSessionHasErrors('amount');
        }

        $this->assertCount(0, $this->stripeCalls);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_user_without_a_stripe_account_cannot_withdraw(): void
    {
        $this->fakeStripe([]);
        $this->actingAs($this->user(['stripe_account_id' => null]));

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload())
            ->assertSessionHasErrors(['withdrawal' => 'Your payout account is not set up yet.']);

        $this->assertCount(0, $this->stripeCalls);
    }

    public function test_inactive_stripe_account_is_rejected(): void
    {
        $this->fakeStripe($this->stripeOk(['GET /v2/core/accounts/acct_test' => $this->accountResponse('pending')]));
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload())
            ->assertSessionHasErrors(['withdrawal' => 'Your payout account is not yet fully verified with Stripe.']);

        $this->assertNoTransferAndUntouchedBalance(1000);
    }

    public function test_selected_external_account_must_be_a_bank_account(): void
    {
        $this->fakeStripe($this->stripeOk([
            'GET /v1/accounts/acct_test/external_accounts/ba_test' => [200, ['id' => 'ba_test', 'object' => 'card']],
        ]));
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload())
            ->assertSessionHasErrors(['withdrawal' => 'Selected bank account is invalid.']);

        $this->assertNoTransferAndUntouchedBalance(1000);
    }

    public function test_stripe_api_error_during_pre_check_is_reported(): void
    {
        $this->fakeStripe($this->stripeOk([
            'GET /v1/accounts/acct_test/external_accounts/ba_test' => $this->stripeError('No such external account', 404),
        ]));
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload())
            ->assertSessionHasErrors(['withdrawal' => 'Unable to verify your Stripe payout account right now.']);

        $this->assertNoTransferAndUntouchedBalance(1000);
    }

    public function test_unexpected_error_during_pre_check_is_reported(): void
    {
        $this->fakeStripe($this->stripeOk([
            'GET /v2/core/accounts/acct_test' => new RuntimeException('network down'),
        ]));
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload())
            ->assertSessionHasErrors(['withdrawal' => 'Unable to verify your payout account right now.']);

        $this->assertNoTransferAndUntouchedBalance(1000);
    }

    // ------------------------------------------------------------------
    // process: platform balance
    // ------------------------------------------------------------------

    public function test_withdrawal_is_rejected_when_the_platform_balance_is_too_low(): void
    {
        $this->fakeStripe($this->stripeOk(['GET /v1/balance' => $this->balanceResponse(5000)]));
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload(['amount' => '100']))
            ->assertSessionHasErrors([
                'withdrawal' => 'This amount is not currently available in the platform balance. Some funds may still be settling.',
            ]);

        $this->assertNoTransferAndUntouchedBalance(1000);
    }

    public function test_withdrawal_is_rejected_when_the_platform_has_no_eur_balance(): void
    {
        $this->fakeStripe($this->stripeOk([
            'GET /v1/balance' => [200, ['object' => 'balance', 'livemode' => false, 'pending' => [], 'available' => [
                ['amount' => 999999, 'currency' => 'usd'],
            ]]],
        ]));
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload())
            ->assertSessionHasErrors('withdrawal');

        $this->assertNoTransferAndUntouchedBalance(1000);
    }

    public function test_balance_check_failure_is_reported(): void
    {
        $this->fakeStripe($this->stripeOk(['GET /v1/balance' => $this->stripeError('Stripe is down', 500)]));
        $this->actingAs($this->user());

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload())
            ->assertSessionHasErrors(['withdrawal' => 'Unable to verify available funds right now.']);

        $this->assertNoTransferAndUntouchedBalance(1000);
    }

    // ------------------------------------------------------------------
    // process: reserving the Saturn balance
    // ------------------------------------------------------------------

    public function test_withdrawal_is_rejected_when_saturn_balance_is_insufficient(): void
    {
        $this->fakeStripe($this->stripeOk());
        $this->actingAs($this->user(['balance' => 50]));

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload(['amount' => '100']))
            ->assertSessionHasErrors([
                'withdrawal' => 'Withdrawal could not be started: Insufficient available Saturn balance.',
            ]);

        $this->assertNoTransferAndUntouchedBalance(50);
    }

    // ------------------------------------------------------------------
    // process: transfer  [needs fix] see class docblock
    // ------------------------------------------------------------------

    public function test_successful_withdrawal_reserves_balance_and_creates_a_transfer(): void
    {
        $this->fakeStripe($this->stripeOk());
        $user = $this->user(['balance' => 1000]);
        $this->actingAs($user);

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload(['amount' => '125.50']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Withdrawal submitted successfully. Funds will settle and be paid out to your bank automatically within a few days.');

        $this->assertEqualsWithDelta(874.50, (float) $user->fresh()->balance, 0.001);

        $transaction = Transaction::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('withdrawal', $transaction->type);
        $this->assertEqualsWithDelta(125.50, (float) $transaction->amount, 0.001);
        $this->assertSame('transfer_created', $transaction->status);
        $this->assertSame('tr_test_123', $transaction->stripe_transfer_id);
        $this->assertStringStartsWith('WD-', $transaction->reference);
        $this->assertSame('Withdrawal to BCR ending in 6789', $transaction->description);

        $calls = $this->stripeCallsTo('POST /v1/transfers');
        $this->assertCount(1, $calls);
        $this->assertEquals(12550, $calls[0]['params']['amount']);
        $this->assertSame('eur', $calls[0]['params']['currency']);
        $this->assertSame('acct_test', $calls[0]['params']['destination']);
        $this->assertSame((string) $transaction->id, $calls[0]['params']['metadata']['transaction_id']);
        $this->assertSame((string) $user->id, $calls[0]['params']['metadata']['user_id']);
        $this->assertSame($transaction->reference, $calls[0]['params']['metadata']['withdrawal_reference']);
    }

    public function test_stripe_transfer_error_restores_the_balance_and_fails_the_transaction(): void
    {
        $this->fakeStripe($this->stripeOk([
            'POST /v1/transfers' => $this->stripeError('Insufficient funds in Stripe account'),
        ]));
        $user = $this->user(['balance' => 1000]);
        $this->actingAs($user);

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload(['amount' => '100']))
            ->assertSessionHasErrors([
                'withdrawal' => 'Stripe could not create the transfer: Insufficient funds in Stripe account',
            ]);

        $this->assertEqualsWithDelta(1000, (float) $user->fresh()->balance, 0.001);

        $transaction = Transaction::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('failed', $transaction->status);
        $this->assertEmpty($transaction->stripe_transfer_id);
    }

    public function test_unknown_transfer_error_keeps_the_balance_reserved_and_marks_the_transaction(): void
    {
        $this->fakeStripe($this->stripeOk([
            'POST /v1/transfers' => new RuntimeException('connection reset'),
        ]));
        $user = $this->user(['balance' => 1000]);
        $this->actingAs($user);

        $this->callAction(WithdrawalController::class, 'process', [], $this->payload(['amount' => '100']))
            ->assertSessionHasErrors([
                'withdrawal' => 'The transfer could not be confirmed. Your withdrawal has been placed on hold while it is checked. Please contact support if this persists.',
            ]);

        // Not restored on purpose, to avoid double withdrawals.
        $this->assertEqualsWithDelta(900, (float) $user->fresh()->balance, 0.001);
        $this->assertSame('transfer_unknown', Transaction::where('user_id', $user->id)->firstOrFail()->status);
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------

    private function user(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'balance' => 1000,
            'stripe_account_id' => 'acct_test',
        ], $overrides));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['amount' => '100', 'external_account_id' => 'ba_test'], $overrides);
    }

    private function accountResponse(string $status): array
    {
        return [200, [
            'id' => 'acct_test',
            'object' => 'v2.core.account',
            'configuration' => ['recipient' => ['capabilities' => ['stripe_balance' => [
                'stripe_transfers' => ['status' => $status],
            ]]]],
        ]];
    }

    private function balanceResponse(int $eurCents): array
    {
        return [200, [
            'object' => 'balance',
            'livemode' => false,
            'pending' => [],
            'available' => [['amount' => $eurCents, 'currency' => 'eur']],
        ]];
    }

    /** Responses for a fully working withdrawal; override single entries per test. */
    private function stripeOk(array $overrides = []): array
    {
        return array_merge([
            'GET /v2/core/accounts/acct_test' => $this->accountResponse('active'),
            'GET /v1/accounts/acct_test/external_accounts/ba_test' => [200, [
                'id' => 'ba_test', 'object' => 'bank_account', 'bank_name' => 'BCR',
                'last4' => '6789', 'currency' => 'ron', 'default_for_currency' => true,
            ]],
            'GET /v1/accounts/acct_test/external_accounts' => [200, [
                'object' => 'list', 'url' => '/v1/accounts/acct_test/external_accounts',
                'has_more' => false, 'data' => [],
            ]],
            'GET /v1/balance' => $this->balanceResponse(500000),
            'POST /v1/transfers' => [200, ['id' => 'tr_test_123', 'object' => 'transfer']],
        ], $overrides);
    }

    private function assertNoTransferAndUntouchedBalance(float $expectedBalance): void
    {
        $this->assertCount(0, $this->stripeCallsTo('POST /v1/transfers'));
        $this->assertDatabaseCount('transactions', 0);
        $this->assertEqualsWithDelta($expectedBalance, (float) User::first()->balance, 0.001);
    }
}