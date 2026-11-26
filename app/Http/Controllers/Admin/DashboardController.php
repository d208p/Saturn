<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetDocument;
use App\Models\BuyoutProposal;
use App\Models\Holding;
use App\Models\PlatformFee;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use App\Models\SellOrder;
use Illuminate\Validation\Rule;
use App\Services\EmailService;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_users'          => User::count(),
            'total_assets'         => Asset::count(),
            'total_volume'         => Transaction::sum('amount'),
            'total_fees_collected' => PlatformFee::sum('amount'),
            'today_fees'           => PlatformFee::whereDate('created_at', today())->sum('amount'),
            'total_user_balances'  => User::sum('balance'),
        ];

        $recentFees = PlatformFee::with(['user', 'asset'])
            ->latest()
            ->take(10)
            ->get();

        $assets = Asset::latest()->get();

        $buyoutProposals = auth()->user()->isManager()
            ? BuyoutProposal::with('asset')->latest()->get()
            : collect();

        $users = auth()->user()->isManager()
            ? User::orderByDesc('is_admin')->orderBy('name')->get()
            : collect();

        // Operator-submitted documents waiting for manager verification
        $pendingDocuments = auth()->user()->isManager()
            ? AssetDocument::with(['asset', 'uploader'])->pending()->oldest()->get()
            : collect();

        return view('admin.admin', compact('stats', 'assets', 'recentFees', 'buyoutProposals', 'users', 'pendingDocuments'));
    }

    /**
     * Create a buyout proposal (Initiated by corporate buyer).
     */
    public function createBuyoutProposal(Request $request)
    {
        $validated = $request->validate([
            'asset_id'       => 'required|exists:assets,id',
            'buyer_name'     => 'required|string|max:255',
            'offered_amount' => 'required|numeric|min:0.01',
            'voting_days'    => 'required|integer|min:1|max:30',
        ]);

        BuyoutProposal::create([
            'asset_id'       => $validated['asset_id'],
            'buyer_name'     => $validated['buyer_name'],
            'offered_amount' => $validated['offered_amount'],
            'voting_ends_at' => now()->addDays((int) $validated['voting_days']),
            'status'         => 'voting',
        ]);

        return back()->with('success', 'Corporate buyout offer listed and voting opened.');
    }

    /**
     * Execute final payout for an approved buyout.
     */
    
/**
 * Execute final payout for an approved buyout.
 * All secondary-market listings are cancelled at the buyout price.
 */
public function approveBuyout(BuyoutProposal $proposal)
{
    try {
        $netPayoutPool = DB::transaction(function () use ($proposal) {

            // Lock proposal to prevent duplicate execution.
            $proposal = BuyoutProposal::whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($proposal->status, [
                'approved_pending_payout',
                'voting',
            ], true)) {
                throw new \RuntimeException(
                    'This proposal cannot be executed.'
                );
            }

            // Lock the asset.
            $asset = Asset::whereKey($proposal->asset_id)
                ->lockForUpdate()
                ->firstOrFail();

            $totalShares = (int) $asset->total_shares;

            if ($totalShares <= 0) {
                throw new \RuntimeException(
                    'Invalid asset share supply.'
                );
            }

            // Verify the 66% approval threshold.
            $yesVotes = $proposal->totalYesVotes();
            $yesPercent = ($yesVotes / $totalShares) * 100;

            if ($yesPercent < 66.0) {
                throw new \RuntimeException(
                    'Buyout threshold (66%) has not been reached.'
                );
            }

            // Calculate buyout proceeds.
            $grossAmount = (float) $proposal->offered_amount;

            $platformFeeAmount = $grossAmount * 0.01;
            $netPayoutPool = $grossAmount - $platformFeeAmount;

            // Record the 1% platform fee.
            PlatformFee::create([
                'user_id'        => auth()->id(),
                'asset_id'       => $asset->id,
                'source'         => 'buyout_fee',
                'fee_percentage' => 1.0,
                'amount'         => $platformFeeAmount,
            ]);

            // Retrieve and lock all shareholders.
            $holdings = Holding::where('asset_id', $asset->id)
                ->where('shares_owned', '>', 0)
                ->lockForUpdate()
                ->get();

            // Cancel secondary-market listings BEFORE deleting holdings.
            // Listed shares remain owned by their original shareholders.
            SellOrder::where('asset_id', $asset->id)
                ->where('status', 'active')
                ->delete();

            // Distribute the buyout proceeds proportionally.
            foreach ($holdings as $holding) {

                $userShareRatio = $holding->shares_owned / $totalShares;

                $userPayout = $netPayoutPool * $userShareRatio;

                $user = User::whereKey($holding->user_id)
                    ->lockForUpdate()
                    ->first();

                if ($user) {
                    $user->increment('balance', $userPayout);

                    Transaction::create([
                        'user_id'  => $user->id,
                        'asset_id' => $asset->id,
                        'type'     => 'distribution',
                        'amount'   => $userPayout,
                        'shares'   => $holding->shares_owned,
                        'status'   => 'completed',
                    ]);
                }

                // Remove the shareholder's ownership.
                $holding->delete();
            }

            // Close the acquired asset.
            $asset->update([
                'status'           => 'closed',
                'available_shares' => 0,
            ]);

            // Prevent the proposal from being executed again.
            $proposal->update([
                'status' => 'completed',
            ]);

            return $netPayoutPool;
        });

    } catch (\RuntimeException $e) {
        return back()->with('error', $e->getMessage());
    }

    Cache::forget("asset:{$proposal->asset_id}:distributions");
    Cache::forget('market:new_projects:ids');

    return back()->with(
        'success',
        'Buyout executed. Net proceeds of €' .
        number_format($netPayoutPool, 2) .
        ' distributed to shareholders. All active secondary-market listings have been cancelled.'
    );
}


    public function distributeProfit(Request $request, EmailService $emailService)
    {
        $request->validate([
            'asset_id'     => 'required|exists:assets,id',
            'total_amount' => 'required|numeric|min:0.01',
        ]);

        $asset = Asset::findOrFail($request->asset_id);
        $grossProfit = (float) $request->total_amount;

        // Calculate circulating shares (Total shares minus currently available unsold shares)
        $circulatingShares = $asset->total_shares - $asset->available_shares;

        if ($circulatingShares <= 0) {
            return back()->with('error', 'Distribution failed: No users currently own shares of this asset.');
        }

        $taxPercentage = 12.10;

        // Calculate per-share metrics to ensure exact proportional distribution and tax splitting
        $grossPerShare = $grossProfit / $circulatingShares;
        $taxPerShare = $grossPerShare * ($taxPercentage / 100);
        $netPerShare = $grossPerShare - $taxPerShare;

        $holdings = Holding::where('asset_id', $asset->id)
            ->where('shares_owned', '>', 0)
            ->get();

        DB::transaction(function () use ($holdings, $netPerShare, $taxPerShare, $asset, $taxPercentage, $emailService) {
            $totalNetDistributed = 0;
            $totalTaxCollected = 0;

            foreach ($holdings as $holding) {
                $user = User::find($holding->user_id);
                if (!$user) continue;

                // Calculate user-specific amounts based on their owned shares
                $userNetProfit = $holding->shares_owned * $netPerShare;
                $userTaxAmount = $holding->shares_owned * $taxPerShare;

                $totalNetDistributed += $userNetProfit;
                $totalTaxCollected += $userTaxAmount;

                // 1. Credit user's balance with their share of the NET profit
                $user->increment('balance', $userNetProfit);

                // 2. Log the income transaction for the user
                Transaction::create([
                    'user_id'  => $user->id,
                    'asset_id' => $asset->id,
                    'type'     => 'income',
                    'amount'   => $userNetProfit,
                    'shares'   => $holding->shares_owned,
                    'status'   => 'completed',
                ]);

                // 3. Record an individual platform fee entry for THIS user's holding tax portion
                \App\Models\PlatformFee::create([
                    'user_id'        => $user->id,
                    'asset_id'       => $asset->id,
                    'source'         => 'management_tax',
                    'amount'         => $userTaxAmount,
                    'fee_percentage' => $taxPercentage,
                ]);

                // 4. Send an email notification to each owner individually
                $emailService->sendTransactionalEmail(
                    $user,
                    'Profit Distribution Received for ' . $asset->title,
                    'emails.profit-distribution',
                    [
                        'userName'  => $user->name,
                        'assetName' => $asset->title,
                        'amount'    => $userNetProfit,
                        'shares'    => $holding->shares_owned,
                        'taxAmount' => $userTaxAmount
                    ]
                );
            }
        });

        foreach ($holdings as $holding) {
            Cache::forget(
                "income:statistics:{$holding->user_id}:" . now()->year
            );
        }

        return back()->with('success', "Successfully distributed profits across shareholders of {$asset->title} with individual management tax records created and notification emails sent.");
    }

    public function storeAsset(Request $request)
{
    $validated = $request->validate([
        'title'               => 'required|string|max:255',
        'category'            => 'required|string|max:255',
        'country'             => 'required|string|max:255',
        'description'         => 'nullable|string',
        'total_valuation'     => 'required|numeric|min:0',
        'total_shares'        => 'required|integer|min:1',
        'share_price'         => 'required|numeric|min:0',
        'images'              => 'required|array|min:1', // Ensure at least one image
        'images.*'            => 'image|mimes:jpeg,png,jpg,webp|max:10240', // Validate each file
    ]);

    $imagePaths = [];
    if ($request->hasFile('images')) {
        foreach ($request->file('images') as $image) {
            $imagePaths[] = $image->store('assets', 'public');
        }
    }

    $validated['images'] = $imagePaths;
    $validated['available_shares'] = $validated['total_shares'];
    $validated['status'] = 'active';

    Asset::create($validated);
    Cache::forget('market:new_projects:ids');

    return back()->with('success', 'New asset created with image gallery successfully.');
}

    /**
     * Terminate an active asset, refund shareholders (investment + 4.9% primary fee),
     * remove associated platform fee records, and mark the asset as exited.
     */
    public function endTerm(Asset $asset)
    {
        if ($asset->status !== 'active') {
            return back()->with('error', 'Only active assets can be terminated.');
        }

        DB::transaction(function () use ($asset) {
            // 1. Retrieve all active holdings for this asset
            $holdings = Holding::where('asset_id', $asset->id)
                ->where('shares_owned', '>', 0)
                ->get();

            foreach ($holdings as $holding) {
                // Base invested amount for current shares owned
                $baseAmount = $holding->shares_owned * $asset->share_price;

                // Calculate 4.9% primary market fee refund (e.g., €10.00 base -> €0.49 fee -> €10.49 total)
                $feeRefund = $baseAmount * 0.049;
                $totalRefund = $baseAmount + $feeRefund;

                $user = User::find($holding->user_id);
                if ($user) {
                    // Credit full amount + fee back to the user's cash balance
                    $user->increment('balance', $totalRefund);

                    // Record the full refund transaction log
                    Transaction::create([
                        'user_id'  => $user->id,
                        'asset_id' => $asset->id,
                        'type'     => 'distribution',
                        'amount'   => $totalRefund,
                        'shares'   => $holding->shares_owned,
                        'status'   => 'completed',
                    ]);
                }

                // Delete user's holding record
                $holding->delete();
            }

            // 2. Remove all logged platform fee entries for this asset from the database ledger
            PlatformFee::where('asset_id', $asset->id)->delete();

            // 3. Update the asset status to 'closed' and clear remaining available shares
            $asset->update([
                'status'           => 'closed',
                'available_shares' => 0,
            ]);
        });

        Cache::forget("asset:{$asset->id}:distributions");
        Cache::forget('market:new_projects:ids');

        return back()->with('success', "Terminated asset '{$asset->title}'. All shareholders have been refunded their principal plus the 4.9% primary fee, and fee records have been purged.");
    }

    /**
 * Show the dedicated admin detail and edit page for an asset.
 */
public function editAsset(Asset $asset)
{
    // Load holdings and statistics specific to this asset
    $totalShareholders = Holding::where('asset_id', $asset->id)
        ->where('shares_owned', '>', 0)
        ->count();

    $circulatingShares = $asset->total_shares - $asset->available_shares;

    $operators = User::where('role', 'operator')->where('is_admin', true)->orderBy('name')->get();

    return view('admin.edit', compact('asset', 'totalShareholders', 'circulatingShares', 'operators'));
}

/**
 * Update the specified asset in the database.
 */

public function updateAsset(Request $request, Asset $asset)
{
    $validated = $request->validate([
        'title'                => 'required|string|max:255',
        'category'             => 'required|string|max:255',
        'country'              => 'required|string|max:255',
        'description'          => 'nullable|string',
        'total_valuation'      => 'required|numeric|min:0',
        'share_price'           => 'required|numeric|min:0',
        'development_exposure' => 'nullable|numeric|min:0|max:100',
        'market_liquidity'     => 'required|string|max:255',
        'status'               => 'required|in:draft,active,funded,closed',

        'operator_id' => [
            'nullable',
            Rule::exists('users', 'id')
                ->where('role', 'operator')
                ->where('is_admin', true),
        ],

        'images'   => 'nullable|array',
        'images.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240',
    ]);

    // Handle operator assignment separately from mass assignment.
    $operatorId = $validated['operator_id'] ?? null;
    unset($validated['operator_id']);

    // Handle image uploads.
    if ($request->hasFile('images')) {
        $newPaths = [];

        foreach ($request->file('images') as $image) {
            $newPaths[] = $image->store('assets', 'public');
        }

        $existing = $asset->images ?? [];
        $validated['images'] = array_merge($existing, $newPaths);
    }

    // Update regular asset attributes.
    $asset->update($validated);

    // Explicitly assign the operator.
    $asset->operator_id = $operatorId;
    $asset->save();

    Cache::forget('market:new_projects:ids');

    return back()->with('success', 'Asset details updated successfully.');
}


public function updateUserRole(Request $request, User $user)
{
    $validated = $request->validate([
        'is_admin' => 'required|boolean',
        'role'     => 'nullable|string|in:manager,accountant,operator',
    ]);

    $isAdmin = (bool) $validated['is_admin'];
    $role    = $validated['role'] ?? null;
    $role    = $role === '' ? null : $role;

    if ($isAdmin) {
        // Admins run the back office: manager or accountant only
        if (!in_array($role, ['manager', 'accountant', 'operator'], true)) {
            return back()->with('error', 'An admin user must be assigned a valid role (manager or accountant).');
        }
    } else {
        // Non-admins can be a plain user or an operator. Manager/accountant need admin access.
        if (!in_array($role, [null, 'operator'], true)) {
            return back()->with('error', 'Manager and accountant roles require admin status.');
        }
    }

    $user->update([
        'is_admin' => $isAdmin,
        'role'     => $role,
    ]);

    // If this user is no longer an operator, release the assets they were managing
    if ($role !== 'operator') {
        Asset::where('operator_id', $user->id)->update(['operator_id' => null]);
    }

    return back()->with('success', "User permissions and role updated successfully for {$user->name}.");
}
}