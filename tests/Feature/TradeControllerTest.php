<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Asset;
use App\Models\Holding;
use App\Models\Transaction;
use App\Models\PlatformFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TradeControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Asset $asset;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'balance' => 10000,
        ]);

        $this->asset = Asset::factory()->create([
            'status' => 'active',
            'share_price' => 100,
            'available_shares' => 100,
            'total_shares' => 100,
        ]);

        $this->actingAs($this->user);
    }

    /** @test */
    public function test_user_can_view_trade_page(): void
    {
        $response = $this->get(route('trade.show', $this->asset));

        $response->assertOk();
    }

    /** @test */
    public function test_trade_page_returns_json_when_requested(): void
    {
        $response = $this->getJson(route('trade.show', $this->asset));

        $response->assertOk()
            ->assertJsonPath('platform_fee_percent', 4.9);
    }

    /** @test */
    public function test_user_can_purchase_shares(): void
    {
        $response = $this->post(route('trade.store', $this->asset), [
            'shares' => 5,
        ]);

        $response->assertRedirect('/portfolio#holdings');

        // 5 × €100 = €500
        // €500 × 4.9% = €24.50
        // Total = €524.50

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'balance' => 9475.50,
        ]);

        $this->assertDatabaseHas('assets', [
            'id' => $this->asset->id,
            'available_shares' => 95,
        ]);

        $this->assertDatabaseHas('holdings', [
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 5,
            'total_invested' => 500,
        ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'type' => 'buy_equity',
            'amount' => 524.50,
            'shares' => 5,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('platform_fees', [
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'source' => 'primary_market',
            'amount' => 24.50,
            'fee_percentage' => 4.9,
        ]);
    }

    /** @test */
    public function test_user_can_buy_more_shares_of_an_existing_holding(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 10,
            'total_invested' => 1000,
        ]);

        $this->post(route('trade.store', $this->asset), [
            'shares' => 5,
        ]);

        $this->assertDatabaseHas('holdings', [
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 15,
            'total_invested' => 1500,
        ]);
    }

    /** @test */
    public function test_user_cannot_buy_more_shares_than_available(): void
    {
        $response = $this->post(route('trade.store', $this->asset), [
            'shares' => 101,
        ]);

        $response->assertSessionHasErrors('trade');

        $this->assertDatabaseHas('assets', [
            'id' => $this->asset->id,
            'available_shares' => 100,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'balance' => 10000,
        ]);

        $this->assertDatabaseCount('transactions', 0);
    }

    /** @test */
    public function test_user_cannot_purchase_with_insufficient_balance(): void
    {
        $this->user->update([
            'balance' => 100,
        ]);

        $response = $this->post(route('trade.store', $this->asset), [
            'shares' => 2,
        ]);

        $response->assertSessionHasErrors('trade');

        $this->assertDatabaseHas('assets', [
            'id' => $this->asset->id,
            'available_shares' => 100,
        ]);

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('platform_fees', 0);
    }

    /** @test */
    public function test_user_cannot_invest_in_closed_offerings(): void
    {
        $this->asset->update([
            'status' => 'closed',
        ]);

        $response = $this->post(route('trade.store', $this->asset), [
            'shares' => 1,
        ]);

        $response->assertSessionHasErrors('trade');

        $this->assertDatabaseCount('transactions', 0);
    }

    /** @test */
    public function test_offering_becomes_funded_when_all_shares_are_sold(): void
    {
        $this->asset->update([
            'available_shares' => 5,
        ]);

        $this->post(route('trade.store', $this->asset), [
            'shares' => 5,
        ]);

        $this->assertDatabaseHas('assets', [
            'id' => $this->asset->id,
            'available_shares' => 0,
            'status' => 'funded',
        ]);
    }

    /** @test */
    public function test_shares_must_be_a_positive_integer(): void
    {
        foreach ([0, -1, 1.5, 'invalid'] as $shares) {
            $response = $this->post(route('trade.store', $this->asset), [
                'shares' => $shares,
            ]);

            $response->assertSessionHasErrors('shares');
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    /** @test */
    public function test_json_purchase_returns_success_message(): void
    {
        $response = $this->postJson(route('trade.store', $this->asset), [
            'shares' => 2,
        ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Shares purchased successfully.',
            ]);
    }

    /** @test */
    public function test_json_purchase_returns_422_when_balance_is_insufficient(): void
    {
        $this->user->update([
            'balance' => 10,
        ]);

        $response = $this->postJson(route('trade.store', $this->asset), [
            'shares' => 2,
        ]);

        $response->assertUnprocessable()
            ->assertJsonStructure(['message']);
    }
}
