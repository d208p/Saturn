<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\SellOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class MarketController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        $projectIds = Cache::remember('market:new_projects:ids', 300, function () {
            return Asset::where('status', 'active')
                ->latest()
                ->pluck('id')
                ->toArray();
        });

        $newProjects = Asset::whereIn('id', $projectIds)
            ->where('status', 'active')
            ->latest()
            ->get();

        // 2. Secondary Market: Asset-uri grupate stil Steam Market
        $secondaryAssets = Asset::whereHas('sellOrders', function ($query) use ($userId) {
                $query->where('status', 'active')
                      ->where('user_id', '!=', $userId);
            })
            ->withCount(['sellOrders as active_listings_count' => function ($query) use ($userId) {
                $query->where('status', 'active')->where('user_id', '!=', $userId);
            }])
            ->withSum(['sellOrders as total_secondary_shares' => function ($query) use ($userId) {
                $query->where('status', 'active')->where('user_id', '!=', $userId);
            }], 'shares')
            ->withMin(['sellOrders as min_price' => function ($query) use ($userId) {
                $query->where('status', 'active')->where('user_id', '!=', $userId);
            }], 'price_per_share')
            ->get();

        // 3. Listings-urile proprii ale utilizatorului
        $userListings = SellOrder::with('asset')
            ->where('user_id', $userId)
            ->latest()
            ->get();

        // 4. Watchlist
        $watchlist = Asset::whereHas('watchlists', function ($query) use ($userId) {
            $query->where('user_id', $userId);
        })->get();

        return view('dashboard.market', compact(
            'newProjects',
            'secondaryAssets',
            'userListings',
            'watchlist'
        ));
    }
}