<?php

namespace App\Http\Controllers;

use App\Models\PlatformFee;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class IncomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $userId = $user->id;
        $year = now()->year;

        // Cached income statistics
        $incomeData = Cache::remember(
            "income:statistics:{$userId}:{$year}",
            300,
            function () use ($user, $userId, $year) {

                $totalIncome = $user->transactions()
                    ->where('type', 'income')
                    ->whereYear('created_at', $year)
                    ->sum('amount');

                $incomeCount = $user->transactions()
                    ->where('type', 'income')
                    ->whereYear('created_at', $year)
                    ->count();

                $averageMonthlyIncome = $incomeCount > 0
                    ? $totalIncome / max(now()->month, 1)
                    : 0;

                $totalFees = PlatformFee::where('user_id', $userId)
                    ->where('source', 'management_tax')
                    ->whereYear('created_at', $year)
                    ->sum('amount');

                $monthlyIncome = $user->transactions()
                    ->select(
                        DB::raw('MONTH(created_at) as month'),
                        DB::raw('SUM(amount) as total')
                    )
                    ->where('type', 'income')
                    ->whereYear('created_at', $year)
                    ->groupBy('month')
                    ->pluck('total', 'month')
                    ->toArray();

                $chartData = [];
                $maxMonthlyVal = max(array_values($monthlyIncome) ?: [1]);

                for ($m = 1; $m <= 12; $m++) {
                    $val = $monthlyIncome[$m] ?? 0;

                    $chartData[] = [
                        'label' => strtoupper(date('M', mktime(0, 0, 0, $m, 1))),
                        'value' => $val,
                        'height' => $val > 0
                            ? round(($val / $maxMonthlyVal) * 100)
                            : 0,
                    ];
                }

                return compact(
                    'totalIncome',
                    'averageMonthlyIncome',
                    'totalFees',
                    'chartData'
                );
            }
        );

        // Upcoming distributions remain dynamic
        $upcomingDistributions = $user->holdings()
            ->with('asset')
            ->get()
            ->map(function ($holding) {
                $yieldPerShare = $holding->asset->yield_per_share ?? 0;

                return [
                    'asset_name' => $holding->asset->title ?? 'Asset',
                    'payout' => $holding->shares_owned * $yieldPerShare,
                    'date' => 'Upcoming',
                ];
            });

        return view('dashboard.income', array_merge(
            $incomeData,
            compact('user', 'upcomingDistributions')
        ));
    }
}
