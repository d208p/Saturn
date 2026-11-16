<?php

namespace App\Http\Controllers;

use App\Models\SellOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ActivityController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $userId = $user->id;

        // 1. Fetch transactions live
        $transactions = $user->transactions()
            ->with('asset')
            ->latest()
            ->paginate(15);

        // 2. Cache sell orders for 60 seconds
        $orders = Cache::remember(
            "activity:user:{$userId}:orders",
            60,
            function () use ($userId) {
                return SellOrder::where('user_id', $userId)
                    ->with('asset')
                    ->latest()
                    ->get();
            }
        );

        return view('dashboard.activity', compact(
            'transactions',
            'orders'
        ));
    }
}
