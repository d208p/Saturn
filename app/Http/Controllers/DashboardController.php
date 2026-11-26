<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Holding;
use App\Models\Transaction;
use App\Models\Asset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Carbon\CarbonPeriod;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $userId = $user->id;
        $today = now();

        // 1. Load current holdings
        $holdings = Holding::where('user_id', $userId)
            ->with('asset')
            ->get();

        // 2. Calculate current portfolio metrics
        $investedValue = $holdings->sum(
            fn ($h) => $h->shares_owned * ($h->asset->share_price ?? 0)
        );

        $totalInvestedCost = $holdings->sum('total_invested');
        $unrealizedGain = $investedValue - $totalInvestedCost;

        $availableCash = $user->balance ?? 0.00;
        $totalPortfolioValue = $investedValue + $availableCash;

        // 3. Cache transaction statistics and performance history
        $dashboardData = Cache::remember(
            "dashboard:user:{$userId}:data",
            60,
            function () use ($userId, $today, $totalPortfolioValue) {

                $transactions = Transaction::where('user_id', $userId)
                    ->where('status', 'completed')
                    ->orderBy('created_at', 'asc')
                    ->get([
                        'id',
                        'created_at',
                        'type',
                        'amount',
                        'asset_id',
                        'shares',
                    ]);

                // Income metrics
                $distributionTransactions = $transactions
                    ->where('type', 'distribution');

                $incomeReceived = $distributionTransactions->sum('amount');

                $thisMonthIncome = $distributionTransactions
                    ->filter(function ($tx) use ($today) {
                        return $tx->created_at
                            && $tx->created_at->year === $today->year
                            && $tx->created_at->month === $today->month;
                    })
                    ->sum('amount');

                // Load all required asset prices in one query
                $assetIds = $transactions
                    ->pluck('asset_id')
                    ->filter()
                    ->unique()
                    ->values();

                $assetPrices = $assetIds->isNotEmpty()
                    ? Asset::whereIn('id', $assetIds)
                        ->pluck('share_price', 'id')
                    : collect();

                // Generate performance history
                $performanceHistory = [];

                if ($transactions->isNotEmpty()) {

                    $currentCash = 0;
                    $sharesHeld = [];
                    $investedVal = 0;

                    $groupedTransactions = $transactions->groupBy(
                        fn ($tx) => $tx->created_at->format('Y-m-d')
                    );

                    $startDate = $transactions->first()
                        ->created_at
                        ->copy()
                        ->startOfDay()
                        ->subDay();

                    $period = CarbonPeriod::create(
                        $startDate,
                        '1 day',
                        $today->copy()->endOfDay()
                    );

                    foreach ($period as $date) {

                        $dateStr = $date->format('Y-m-d');

                        if (isset($groupedTransactions[$dateStr])) {

                            foreach ($groupedTransactions[$dateStr] as $tx) {

                                if (in_array($tx->type, [
                                    'deposit',
                                    'distribution',
                                    'income'
                                ])) {
                                    $currentCash += $tx->amount;

                                } elseif ($tx->type === 'withdrawal') {
                                    $currentCash -= $tx->amount;

                                } elseif (in_array($tx->type, [
                                    'trade',
                                    'buy',
                                    'investment'
                                ])) {
                                    $currentCash -= $tx->amount;

                                    if ($tx->asset_id) {

                                        $assetId = $tx->asset_id;
                                        $shares = $tx->shares ?? 0;
                                        $price = $assetPrices[$assetId] ?? 0;

                                        $sharesHeld[$assetId] =
                                            ($sharesHeld[$assetId] ?? 0) + $shares;

                                        $investedVal += $shares * $price;
                                    }

                                } elseif ($tx->type === 'sell') {
                                    $currentCash += $tx->amount;

                                    if ($tx->asset_id) {

                                        $assetId = $tx->asset_id;
                                        $shares = $tx->shares ?? 0;
                                        $price = $assetPrices[$assetId] ?? 0;

                                        $sharesHeld[$assetId] = max(
                                            0,
                                            ($sharesHeld[$assetId] ?? 0) - $shares
                                        );

                                        $investedVal -= $shares * $price;
                                    }
                                }
                            }
                        }

                        $totalVal = max(0, $currentCash) + $investedVal;

                        $performanceHistory[] = [
                            'date' => $dateStr,
                            'value' => round($totalVal, 2),
                        ];
                    }
                }

                // Ensure the final point matches the live portfolio value
                if (!empty($performanceHistory)) {

                    $todayStr = $today->format('Y-m-d');
                    $lastIndex = count($performanceHistory) - 1;

                    if ($performanceHistory[$lastIndex]['date'] === $todayStr) {
                        $performanceHistory[$lastIndex]['value'] =
                            round($totalPortfolioValue, 2);
                    } else {
                        $performanceHistory[] = [
                            'date' => $todayStr,
                            'value' => round($totalPortfolioValue, 2),
                        ];
                    }

                } else {

                    $performanceHistory = [
                        [
                            'date' => $today->copy()->subDay()->format('Y-m-d'),
                            'value' => round($totalPortfolioValue, 2),
                        ],
                        [
                            'date' => $today->format('Y-m-d'),
                            'value' => round($totalPortfolioValue, 2),
                        ],
                    ];
                }

                return [
                    'incomeReceived' => $incomeReceived,
                    'thisMonthIncome' => $thisMonthIncome,
                    'performanceHistory' => $performanceHistory,
                ];
            }
        );

        $incomeReceived = $dashboardData['incomeReceived'];
        $thisMonthIncome = $dashboardData['thisMonthIncome'];
        $performanceHistory = $dashboardData['performanceHistory'];

        // 4. Cache market counts globally (store as array instead of Eloquent model)
        $marketCounts = Cache::remember(
            'dashboard:market_counts',
            60,
            function () {
                $result = Asset::where('status', 'active')
                    ->selectRaw('
                        COUNT(*) as active_count,
                        COALESCE(
                            SUM(CASE WHEN available_shares > 0 THEN 1 ELSE 0 END),
                            0
                        ) as secondary_count
                    ')
                    ->first();

                // Convert to array or fallback to defaults so we cache plain data
                return [
                    'active_count' => $result->active_count ?? 0,
                    'secondary_count' => $result->secondary_count ?? 0,
                ];
            }
        );

        // Access as array keys instead of object properties
        $activeOpportunitiesCount = (int) $marketCounts['active_count'];
        $secondaryPositionsCount = (int) $marketCounts['secondary_count'];

        // 5. Portfolio yield
        $portfolioYield = $investedValue > 0
            ? ($incomeReceived / $investedValue) * 100
            : 0.0;

        return view('dashboard.dashboard', compact(
            'totalPortfolioValue',
            'investedValue',
            'unrealizedGain',
            'availableCash',
            'incomeReceived',
            'thisMonthIncome',
            'portfolioYield',
            'holdings',
            'activeOpportunitiesCount',
            'secondaryPositionsCount',
            'performanceHistory'
        ));
    }
}
