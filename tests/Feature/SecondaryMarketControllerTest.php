<?php

namespace Tests\Feature\Dashboard;

use App\Http\Controllers\SecondaryMarketController;
use App\Models\Holding;
use App\Models\PlatformFee;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MarketTestHelpers;
use Tests\TestCase;

class SecondaryMarketControllerTest extends TestCase
{
    use RefreshDatabase, MarketTestHelpers;

    // ------------------------------------------------------------------
    // showAssetListings
    // ------------------------------------------------------------------

    public function test_guests_are_redirected_to_login(): void
    {
        $asset = $this->createAsset();

        $this->callAction(SecondaryMarketController::class, 'showAssetListings', [$asset->id])->assertRedirect(route('login'));
        $this->callAction(SecondaryMarketController::class, 'buyFromMarket', [$asset->id], ['shares' => 1])->assertRedirect(route('login'));
    }

    public function test_page_lists_other_users_active_orders_cheapest_first(): void
    {
        $viewer = User::factory()->create();
        $sellerA = User::factory()->create();
        $sellerB = User::factory()->create();
        $asset = $this->createAsset();
        $otherAsset = $this->createAsset(['title' => 'Other']);

        $expensive = $this->createSellOrder($sellerA, $asset, ['shares' => 2, 'price_per_share' => 30]);
        $cheap = $this->createSellOrder($sellerB, $asset, ['shares' => 3, 'price_per_share' => 10]);
        $this->createSellOrder($viewer, $asset, ['shares' => 9, 'price_per_share' => 1]);                          // own order
        $this->createSellOrder($sellerA, $asset, ['shares' => 9, 'price_per_share' => 2, 'status' => 'cancelled']); // inactive
        $this->createSellOrder($sellerA, $otherAsset, ['shares' => 9, 'price_per_share' => 3]);                    // other asset
        $this->actingAs($viewer);

        $this->callAction(SecondaryMarketController::class, 'showAssetListings', [$asset->id])
            ->assertOk()
            ->assertViewIs('dashboard.secondary-asset')
            ->assertViewHas('totalAvailableShares', 5)
            ->assertViewHas('minPrice', fn ($min) => abs((float) $min - 10) < 0.001)
            ->assertViewHas('listings', fn ($listings) => $listings->pluck('id')->all() === [$cheap->id, $expensive->id]);
    }

    public function test_page_handles_an_asset_without_listings(): void
    {
        $asset = $this->createAsset();
        $this->actingAs(User::factory()->create());

        $this->callAction(SecondaryMarketController::class, 'showAssetListings', [$asset->id])
            ->assertOk()
            ->assertViewHas('totalAvailableShares', 0)
            ->assertViewHas('minPrice', 0)
            ->assertViewHas('listings', fn ($listings) => $listings->isEmpty());
    }

    // ------------------------------------------------------------------
    // buyFromMarket: success
    // ------------------------------------------------------------------

    public function test_buyer_can_partially_fill_a_single_order(): void
    {
        $buyer = User::factory()->create(['balance' => 1000]);
        $seller = User::factory()->create(['balance' => 0]);
        $asset = $this->createAsset();
        $order = $this->createSellOrder($seller, $asset, ['shares' => 10, 'price_per_share' => 20]);
        $this->actingAs($buyer);

        $this->callAction(SecondaryMarketController::class, 'buyFromMarket', [$asset->id], ['shares' => 4])
            ->assertRedirect(route('market'))
            ->assertSessionHas('success', 'Achiziție finalizată cu succes!');

        // subtotal 80, fee 3.3% = 2.64, total 82.64
        $this->assertEqualsWithDelta(1000 - 82.64, (float) $buyer->fresh()->balance, 0.001);
        $this->assertEqualsWithDelta(80, (float) $seller->fresh()->balance, 0.001);

        $order->refresh();
        $this->assertSame(6, (int) $order->shares);
        $this->assertSame('active', $order->status);

        $holding = Holding::where('user_id', $buyer->id)->where('asset_id', $asset->id)->firstOrFail();
        $this->assertSame(4, (int) $holding->shares_owned);

        $buy = Transaction::where('user_id', $buyer->id)->firstOrFail();
        $this->assertSame('buy_secondary', $buy->type);
        $this->assertEqualsWithDelta(82.64, (float) $buy->amount, 0.001);
        $this->assertSame(4, (int) $buy->shares);
        $this->assertSame('completed', $buy->status);

        $sell = Transaction::where('user_id', $seller->id)->firstOrFail();
        $this->assertSame('sell_secondary', $sell->type);
        $this->assertEqualsWithDelta(80, (float) $sell->amount, 0.001);
        $this->assertSame(4, (int) $sell->shares);

        $fee = PlatformFee::firstOrFail();
        $this->assertSame($buyer->id, $fee->user_id);
        $this->assertSame('secondary_market', $fee->source);
        $this->assertEqualsWithDelta(2.64, (float) $fee->amount, 0.001);
        $this->assertEqualsWithDelta(3.3, (float) $fee->fee_percentage, 0.001);
    }

    public function test_buying_an_entire_order_marks_it_as_filled(): void
    {
        $buyer = User::factory()->create(['balance' => 1000]);
        $seller = User::factory()->create(['balance' => 0]);
        $asset = $this->createAsset();
        $order = $this->createSellOrder($seller, $asset, ['shares' => 5, 'price_per_share' => 10]);
        $this->actingAs($buyer);

        $this->callAction(SecondaryMarketController::class, 'buyFromMarket', [$asset->id], ['shares' => 5])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('filled', $order->status);
        $this->assertSame(0, (int) $order->shares);
    }

    public function test_purchase_walks_the_order_book_from_the_cheapest_price(): void
    {
        $buyer = User::factory()->create(['balance' => 1000]);
        $cheapSeller = User::factory()->create(['balance' => 0]);
        $dearSeller = User::factory()->create(['balance' => 0]);
        $asset = $this->createAsset();
        $dear = $this->createSellOrder($dearSeller, $asset, ['shares' => 5, 'price_per_share' => 20]);
        $cheap = $this->createSellOrder($cheapSeller, $asset, ['shares' => 3, 'price_per_share' => 10]);
        $this->actingAs($buyer);

        $this->callAction(SecondaryMarketController::class, 'buyFromMarket', [$asset->id], ['shares' => 4])
            ->assertSessionHasNoErrors();

        // 3 x 10 + 1 x 20 = 50; fee 1.65; total 51.65
        $this->assertEqualsWithDelta(1000 - 51.65, (float) $buyer->fresh()->balance, 0.001);
        $this->assertEqualsWithDelta(30, (float) $cheapSeller->fresh()->balance, 0.001);
        $this->assertEqualsWithDelta(20, (float) $dearSeller->fresh()->balance, 0.001);

        $this->assertSame('filled', $cheap->fresh()->status);
        $this->assertSame(4, (int) $dear->fresh()->shares);
        $this->assertSame('active', $dear->fresh()->status);

        $this->assertSame(4, (int) Holding::where('user_id', $buyer->id)->firstOrFail()->shares_owned);
        $this->assertSame(2, Transaction::where('type', 'sell_secondary')->count());
        $this->assertSame(1, Transaction::where('type', 'buy_secondary')->count());
        $this->assertSame(1, PlatformFee::count());
    }

    public function test_buyer_adds_to_an_existing_holding(): void
    {
        $buyer = User::factory()->create(['balance' => 1000]);
        $seller = User::factory()->create();
        $asset = $this->createAsset();
        $this->createHolding($buyer, $asset, ['shares_owned' => 7]);
        $this->createSellOrder($seller, $asset, ['shares' => 5, 'price_per_share' => 10]);
        $this->actingAs($buyer);

        $this->callAction(SecondaryMarketController::class, 'buyFromMarket', [$asset->id], ['shares' => 2]);

        $this->assertSame(9, (int) Holding::where('user_id', $buyer->id)->firstOrFail()->shares_owned);
        $this->assertSame(1, Holding::where('user_id', $buyer->id)->count());
    }

    // ------------------------------------------------------------------
    // buyFromMarket: failures
    // ------------------------------------------------------------------

    public function test_shares_input_is_validated(): void
    {
        $buyer = User::factory()->create(['balance' => 1000]);
        $asset = $this->createAsset();
        $this->actingAs($buyer);

        foreach ([[], ['shares' => 0], ['shares' => 'abc'], ['shares' => 1.5]] as $data) {
            $this->callAction(SecondaryMarketController::class, 'buyFromMarket', [$asset->id], $data)
                ->assertSessionHasErrors('shares');
        }
    }

    public function test_cannot_buy_more_shares_than_other_users_have_listed(): void
    {
        $buyer = User::factory()->create(['balance' => 100000]);
        $seller = User::factory()->create();
        $asset = $this->createAsset();
        $this->createSellOrder($seller, $asset, ['shares' => 3, 'price_per_share' => 10]);
        $this->createSellOrder($seller, $asset, ['shares' => 2, 'price_per_share' => 12]);
        $this->createSellOrder($buyer, $asset, ['shares' => 50, 'price_per_share' => 1]);                          // own listing is not available to buy
        $this->createSellOrder($seller, $asset, ['shares' => 50, 'price_per_share' => 1, 'status' => 'cancelled']);
        $this->actingAs($buyer);

        $this->callAction(SecondaryMarketController::class, 'buyFromMarket', [$asset->id], ['shares' => 6])
            ->assertSessionHasErrors(['buy' => 'Sunt disponibile doar 5 acțiuni pe piață.']);

        $this->assertNothingTraded($buyer, 100000);
    }

    public function test_cannot_buy_with_insufficient_funds_including_the_fee(): void
    {
        // 10 x 10 = 100 + 3.3% = 103.30; buyer has 103.29.
        $buyer = User::factory()->create(['balance' => 103.29]);
        $seller = User::factory()->create(['balance' => 0]);
        $asset = $this->createAsset();
        $order = $this->createSellOrder($seller, $asset, ['shares' => 10, 'price_per_share' => 10]);
        $this->actingAs($buyer);

        $this->callAction(SecondaryMarketController::class, 'buyFromMarket', [$asset->id], ['shares' => 10])
            ->assertSessionHasErrors(['buy' => 'Fonduri insuficiente. Totalul necesar (inclusiv comision 3.3%): €103.30']);

        $this->assertNothingTraded($buyer, 103.29);
        $this->assertSame(10, (int) $order->fresh()->shares);
        $this->assertEqualsWithDelta(0, (float) $seller->fresh()->balance, 0.001);
    }

    // ------------------------------------------------------------------

    private function assertNothingTraded(User $buyer, float $expectedBalance): void
    {
        $this->assertEqualsWithDelta($expectedBalance, (float) $buyer->fresh()->balance, 0.001);
        $this->assertDatabaseCount('holdings', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('platform_fees', 0);
    }
}