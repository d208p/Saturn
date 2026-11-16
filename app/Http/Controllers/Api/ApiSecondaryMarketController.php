<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Holding;
use App\Models\PlatformFee;
use App\Models\SellOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiSecondaryMarketController extends Controller
{
    const PLATFORM_FEE_PERCENT = 3.30;

    public function showAssetListings(Asset $asset)
    {
        $userId = auth()->id();

        $listings = SellOrder::with('user')
            ->where('asset_id', $asset->id)
            ->where('status', 'active')
            ->where('user_id', '!=', $userId)
            ->orderBy('price_per_share', 'asc')
            ->get();

        return response()->json([
            'asset' => $asset,
            'listings' => $listings,
            'total_available_shares' => $listings->sum('shares'),
            'min_price' => $listings->min('price_per_share') ?? 0,
        ]);
    }

    public function buyFromMarket(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'shares' => 'required|integer|min:1',
        ]);

        $buyerId = $request->user()->id;
        $requestedShares = (int) $validated['shares'];

        $result = DB::transaction(function () use ($buyerId, $asset, $requestedShares) {

            // Lock buyer's account.
            $buyer = User::where('id', $buyerId)
                ->lockForUpdate()
                ->firstOrFail();

            // Lock available orders to prevent simultaneous purchases.
            $availableOrders = SellOrder::where('asset_id', $asset->id)
                ->where('status', 'active')
                ->where('user_id', '!=', $buyerId)
                ->orderBy('price_per_share', 'asc')
                ->lockForUpdate()
                ->get();

            $totalSharesAvailable = $availableOrders->sum('shares');

            if ($requestedShares > $totalSharesAvailable) {
                return [
                    'error' => "Only {$totalSharesAvailable} shares are currently available.",
                    'code' => 'INSUFFICIENT_SHARES',
                ];
            }

            $remainingShares = $requestedShares;
            $totalSubtotal = 0;
            $ordersToFulfill = [];

            foreach ($availableOrders as $order) {
                if ($remainingShares <= 0) {
                    break;
                }

                $sharesToTake = min($remainingShares, $order->shares);
                $cost = $sharesToTake * $order->price_per_share;

                $totalSubtotal += $cost;

                $ordersToFulfill[] = [
                    'order' => $order,
                    'shares' => $sharesToTake,
                    'cost' => $cost,
                ];

                $remainingShares -= $sharesToTake;
            }

            $platformFee = $totalSubtotal * (self::PLATFORM_FEE_PERCENT / 100);
            $totalCost = $totalSubtotal + $platformFee;

            if ($buyer->balance < $totalCost) {
                return [
                    'error' => 'Insufficient funds.',
                    'code' => 'INSUFFICIENT_FUNDS',
                ];
            }

            // Deduct buyer's balance.
            $buyer->decrement('balance', $totalCost);

            $totalSharesBought = 0;
            $sellerTransactions = [];

            foreach ($ordersToFulfill as $item) {
                $order = $item['order'];
                $sharesTaken = $item['shares'];
                $payout = $item['cost'];

                $totalSharesBought += $sharesTaken;

                // Credit seller.
                $seller = User::where('id', $order->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $seller->increment('balance', $payout);

                // Update order.
                if ($sharesTaken == $order->shares) {
                    $order->update([
                        'shares' => 0,
                        'status' => 'filled',
                    ]);
                } else {
                    $order->decrement('shares', $sharesTaken);
                }

                Transaction::create([
                    'user_id' => $seller->id,
                    'asset_id' => $asset->id,
                    'type' => 'sell_secondary',
                    'amount' => $payout,
                    'shares' => $sharesTaken,
                    'status' => 'completed',
                ]);

                $sellerTransactions[] = [
                    'seller_id' => $seller->id,
                    'shares' => $sharesTaken,
                    'payout' => round($payout, 2),
                ];
            }

            // Update buyer's holdings.
            $buyerHolding = Holding::firstOrCreate(
                [
                    'user_id' => $buyerId,
                    'asset_id' => $asset->id,
                ],
                ['shares_owned' => 0]
            );

            $buyerHolding->increment('shares_owned', $totalSharesBought);

            // Record buyer transaction.
            Transaction::create([
                'user_id' => $buyerId,
                'asset_id' => $asset->id,
                'type' => 'buy_secondary',
                'amount' => $totalCost,
                'shares' => $totalSharesBought,
                'status' => 'completed',
            ]);

            // Record platform fee.
            PlatformFee::create([
                'user_id' => $buyerId,
                'asset_id' => $asset->id,
                'source' => 'secondary_market',
                'amount' => $platformFee,
                'fee_percentage' => self::PLATFORM_FEE_PERCENT,
            ]);

            return [
                'success' => true,
                'trade' => [
                    'asset_id' => $asset->id,
                    'shares' => $totalSharesBought,
                    'subtotal' => round($totalSubtotal, 2),
                    'platform_fee' => round($platformFee, 2),
                    'total_cost' => round($totalCost, 2),
                    'seller_transactions' => $sellerTransactions,
                ],
            ];
        }, 3);

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
                'code' => $result['code'],
            ], 422);
        }

        return response()->json([
            'message' => 'Purchase completed successfully.',
            'trade' => $result['trade'],
        ], 201);
    }
}
