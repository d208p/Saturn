<?php

namespace App\Http\Controllers;

use App\Models\BuyoutProposal;
use App\Models\BuyoutVote;
use App\Models\Holding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\SellOrder;

class BuyoutController extends Controller
{   
    public function vote(Request $request, BuyoutProposal $proposal)
    {
        $request->validate([
            'vote' => 'required|in:yes,no',
        ]);

        $user = Auth::user();

        $result = DB::transaction(function () use ($proposal, $user, $request) {

            // Lock proposal to serialize voting operations.
            $proposal = BuyoutProposal::whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($proposal->status !== 'voting') {
                return 'Voting is no longer active for this proposal.';
            }

            if (now()->greaterThan($proposal->voting_ends_at)) {
                return 'The voting period has expired.';
            }

            // Lock and retrieve the user's available holding.
            $holding = Holding::where('user_id', $user->id)
                ->where('asset_id', $proposal->asset_id)
                ->lockForUpdate()
                ->first();

            $holdingShares = (int) ($holding?->shares_owned ?? 0);

            // Retrieve shares temporarily held in active sell orders.
            $activeOrders = SellOrder::where('user_id', $user->id)
                ->where('asset_id', $proposal->asset_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->get();

            $listedShares = (int) $activeOrders->sum('shares');

            // Total voting power includes listed shares.
            $votingWeight = $holdingShares + $listedShares;

            if ($votingWeight < 1) {
                return 'You must own at least 1 share to vote.';
            }

            // Register or update the user's vote.
            BuyoutVote::updateOrCreate(
                [
                    'buyout_proposal_id' => $proposal->id,
                    'user_id' => $user->id,
                ],
                [
                    'vote' => $request->vote,
                    'weight' => $votingWeight,
                ]
            );

            $totalShares = $proposal->asset->total_shares;

            if ($totalShares <= 0) {
                throw new \RuntimeException('Invalid asset share supply.');
            }

            $yesVotes = $proposal->totalYesVotes();
            $noVotes = $proposal->totalNoVotes();

            $yesPercent = ($yesVotes / $totalShares) * 100;
            $noPercent = ($noVotes / $totalShares) * 100;

            if ($yesPercent >= 66.0) {
                $proposal->update([
                    'status' => 'approved_pending_payout',
                ]);
            } elseif ($noPercent > 34.0) {
                $proposal->update([
                    'status' => 'rejected',
                ]);
            }

            return null;
        });

        if ($result !== null) {
            return back()->withErrors([
                'buyout' => $result,
            ]);
        }

        return back()->with(
            'success',
            'Your vote has been cast successfully. Your voting power includes all shares listed on the secondary market.'
        );
    }
}