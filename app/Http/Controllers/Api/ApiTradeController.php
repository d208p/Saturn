<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Holding;
use App\Models\PlatformFee;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ApiTradeController extends Controller
{
    /**
     * Primary market platform fee: 4.9%.
     */
    const PLATFORM_FEE_PERCENT = 0.049;

    public function show(Request $request, Asset $asset)
    {
        $user = $request->user();
 
        $userShares = (float) (Holding::where('user_id', $user->id)
            ->where('asset_id', $asset->id)
            ->value('shares_owned') ?? 0);
 
        return response()->json([
            'asset' => [
                'id' => $asset->id,
                'title' => $asset->title,
                'share_price' => (float) $asset->share_price,
                'available_shares' => (int) $asset->available_shares,
                'status' => $asset->status,
            ],
            'user_shares' => $userShares,
            'balance' => (float) $user->balance, // Hardcoded: assumes users.balance, as store() uses
            'platform_fee_percent' => self::PLATFORM_FEE_PERCENT * 100,
        ]);
    }
 

    public function store(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'shares' => 'required|integer|min:1',
        ]);

        $shares = (int) $validated['shares'];
        $userId = $request->user()->id;

        $result = DB::transaction(function () use ($userId, $asset, $shares) {
            $user = DB::table('users')
                ->where('id', $userId)
                ->lockForUpdate()
                ->first();

            $lockedAsset = Asset::where('id', $asset->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($lockedAsset->status, ['funding', 'active'], true)) {
                return [
                    'error' => 'This offering is not open for investment.',
                    'code' => 'OFFERING_CLOSED',
                ];
            }

            if ($lockedAsset->available_shares < $shares) {
                return [
                    'error' => 'Not enough available shares remaining.',
                    'code' => 'INSUFFICIENT_SHARES',
                ];
            }

            $subtotal = $shares * $lockedAsset->share_price;
            $platformFee = $subtotal * self::PLATFORM_FEE_PERCENT;
            $totalCost = $subtotal + $platformFee;

            if ($user->balance < $totalCost) {
                return [
                    'error' => 'Insufficient funds in account balance.',
                    'code' => 'INSUFFICIENT_FUNDS',
                ];
            }

            DB::table('users')
                ->where('id', $userId)
                ->decrement('balance', $totalCost);

            $lockedAsset->decrement('available_shares', $shares);

            if ($lockedAsset->available_shares == 0) {
                $lockedAsset->update(['status' => 'funded']);
            }

            $holding = Holding::firstOrNew([
                'user_id' => $userId,
                'asset_id' => $lockedAsset->id,
            ]);

            $holding->shares_owned = ($holding->shares_owned ?? 0) + $shares;
            $holding->total_invested = ($holding->total_invested ?? 0) + $subtotal;
            $holding->save();

            Transaction::create([
                'user_id' => $userId,
                'asset_id' => $lockedAsset->id,
                'type' => 'buy_equity',
                'amount' => $totalCost,
                'shares' => $shares,
                'status' => 'completed',
            ]);

            PlatformFee::create([
                'user_id' => $userId,
                'asset_id' => $lockedAsset->id,
                'source' => 'primary_market',
                'amount' => $platformFee,
                'fee_percentage' => self::PLATFORM_FEE_PERCENT * 100,
            ]);

            return [
                'success' => true,
                'trade' => [
                    'asset_id' => $lockedAsset->id,
                    'shares' => $shares,
                    'subtotal' => round($subtotal, 2),
                    'platform_fee' => round($platformFee, 2),
                    'total_cost' => round($totalCost, 2),
                ],
            ];
        });

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
                'code' => $result['code'],
            ], 422);
        }

        // Invalidate market cache after successful purchase.
        Cache::forget('market:new_projects:ids');

        return response()->json([
            'message' => 'Shares purchased successfully.',
            'trade' => $result['trade'],
        ], 201);
    }
}
