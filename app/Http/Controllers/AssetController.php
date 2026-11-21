<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Holding;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class AssetController extends Controller
{
    public function show(Asset $asset)
    {
        $user = Auth::user();

        // Check if the asset is in the user's watchlist
        $isWatched = $user ? $asset->watchlists()->where('user_id', $user->id)->exists() : false;

        // User's holding in this asset
        $holding = $user->holdings()
            ->where('asset_id', $asset->id)
            ->first();

        // Position calculations
        $unitsOwned = $holding?->shares_owned ?? 0;
        $totalInvested = $holding?->total_invested ?? 0;
        $currentValue = $unitsOwned * $asset->share_price;

        $avgPurchasePrice = $unitsOwned > 0
            ? $totalInvested / $unitsOwned
            : 0;

        $unrealizedGain = $currentValue - $totalInvested;

        // Cache plain arrays, not Eloquent models: models can come back from the
        // cache as incomplete objects/strings (Laravel 13 cache unserialize rules).
        // Same key as before so Cache::forget("asset:{id}:distributions") still works.
        $cacheKey = "asset:{$asset->id}:distributions";

        $loadRows = fn () => Transaction::where('asset_id', $asset->id)
            ->where('type', 'distribution')
            ->where('status', 'completed')
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($t) => [
                'created_at' => $t->created_at->toIso8601String(),
                'amount'     => (string) $t->amount,
            ])
            ->all();

        $rows = Cache::remember($cacheKey, 300, $loadRows);

        // An entry cached in the old format is not a list of arrays: rebuild it once
        if ($rows && !is_array(reset($rows))) {
            Cache::forget($cacheKey);
            $rows = Cache::remember($cacheKey, 300, $loadRows);
        }

        $distributions = collect($rows)->map(fn ($r) => (object) [
            'created_at' => \Illuminate\Support\Carbon::parse($r['created_at']),
            'amount'     => $r['amount'],
        ]);

        // Business transparency: only documents a manager has verified
        $documents = $asset->documents()
            ->verified()
            ->latest('reviewed_at')
            ->get();

        // Same rule as Admin\DocumentController@download: shareholders, staff,
        // or the asset's own operator may download.
        $canDownloadDocuments = $unitsOwned > 0
            || $user->isManager()
            || $user->isAccountant()
            || ($user->isOperator() && $asset->operator_id === $user->id);

        return view('dashboard.asset', compact(
            'asset',
            'unitsOwned',
            'totalInvested',   // was computed but never passed to the view
            'currentValue',
            'avgPurchasePrice',
            'unrealizedGain',
            'distributions',
            'isWatched',
            'documents',
            'canDownloadDocuments'
        ));
    }

    public function toggleWatch(Asset $asset)
    {
        $user = Auth::user();
        $watchlistEntry = $asset->watchlists()->where('user_id', $user->id)->first();

        if ($watchlistEntry) {
            $watchlistEntry->delete();
            $status = 'removed';
        } else {
            $asset->watchlists()->create(['user_id' => $user->id]);
            $status = 'added';
        }

        if (request()->expectsJson()) {
            return response()->json(['status' => $status]);
        }

        return back();
    }
}