<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Asset;
use App\Models\Holding;
use App\Models\BuyoutProposal;
use App\Models\BuyoutVote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyoutControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Asset $asset;
    private BuyoutProposal $proposal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        $this->asset = Asset::factory()->create([
            'total_shares' => 100,
            'available_shares' => 0,
            'status' => 'active',
        ]);

        $this->proposal = BuyoutProposal::factory()->create([
            'asset_id' => $this->asset->id,
            'status' => 'voting',
            'voting_ends_at' => now()->addDays(7),
        ]);

        $this->actingAs($this->user);
    }

    public function test_shareholder_can_vote_yes(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 10,
        ]);

        $response = $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'yes']
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('buyout_votes', [
            'buyout_proposal_id' => $this->proposal->id,
            'user_id' => $this->user->id,
            'vote' => 'yes',
            'weight' => 10,
        ]);
    }

    /** @test */
    public function test_shareholder_can_vote_no(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 15,
        ]);

        $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'no']
        );

        $this->assertDatabaseHas('buyout_votes', [
            'buyout_proposal_id' => $this->proposal->id,
            'user_id' => $this->user->id,
            'vote' => 'no',
            'weight' => 15,
        ]);
    }

    /** @test */
    public function test_vote_weight_equals_number_of_shares_owned(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 25,
        ]);

        $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'yes']
        );

        $vote = BuyoutVote::where('user_id', $this->user->id)
            ->where('buyout_proposal_id', $this->proposal->id)
            ->first();

        $this->assertEquals(25, $vote->weight);
    }

    /** @test */
    public function test_user_cannot_vote_without_owning_shares(): void
    {
        $response = $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'yes']
        );

        $response->assertSessionHasErrors('buyout');

        $this->assertDatabaseCount('buyout_votes', 0);
    }

    /** @test */
    public function test_voting_is_rejected_when_proposal_is_not_active(): void
    {
        $this->proposal->update([
            'status' => 'approved_pending_payout',
        ]);

        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 10,
        ]);

        $response = $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'yes']
        );

        $response->assertSessionHasErrors('buyout');

        $this->assertDatabaseCount('buyout_votes', 0);
    }

    /** @test */
    public function test_voting_is_rejected_after_expiration(): void
    {
        $this->proposal->update([
            'voting_ends_at' => now()->subMinute(),
        ]);

        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 10,
        ]);

        $response = $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'yes']
        );

        $response->assertSessionHasErrors('buyout');

        $this->assertDatabaseCount('buyout_votes', 0);
    }

    /** @test */
    public function test_proposal_is_approved_when_yes_votes_reach_66_percent(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 66,
        ]);

        $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'yes']
        );

        $this->assertDatabaseHas('buyout_proposals', [
            'id' => $this->proposal->id,
            'status' => 'approved_pending_payout',
        ]);
    }

    /** @test */
    public function test_proposal_is_not_approved_below_66_percent(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 65,
        ]);

        $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'yes']
        );

        $this->assertDatabaseHas('buyout_proposals', [
            'id' => $this->proposal->id,
            'status' => 'voting',
        ]);
    }

    /** @test */
    public function test_proposal_is_rejected_when_no_votes_exceed_34_percent(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 35,
        ]);

        $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'no']
        );

        $this->assertDatabaseHas('buyout_proposals', [
            'id' => $this->proposal->id,
            'status' => 'rejected',
        ]);
    }

    /** @test */
    public function test_proposal_is_not_rejected_at_exactly_34_percent_no_votes(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 34,
        ]);

        $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'no']
        );

        $this->assertDatabaseHas('buyout_proposals', [
            'id' => $this->proposal->id,
            'status' => 'voting',
        ]);
    }

    /** @test */
    public function user_can_change_their_vote(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 20,
        ]);

        BuyoutVote::factory()->create([
            'buyout_proposal_id' => $this->proposal->id,
            'user_id' => $this->user->id,
            'vote' => 'yes',
            'weight' => 20,
        ]);

        $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'no']
        );

        $this->assertDatabaseHas('buyout_votes', [
            'buyout_proposal_id' => $this->proposal->id,
            'user_id' => $this->user->id,
            'vote' => 'no',
            'weight' => 20,
        ]);

        $this->assertDatabaseCount('buyout_votes', 1);
    }

    /** @test */
    public function test_vote_must_be_yes_or_no(): void
    {
        Holding::factory()->create([
            'user_id' => $this->user->id,
            'asset_id' => $this->asset->id,
            'shares_owned' => 10,
        ]);

        $response = $this->post(
            route('buyout.vote', $this->proposal),
            ['vote' => 'maybe']
        );

        $response->assertSessionHasErrors('vote');

        $this->assertDatabaseCount('buyout_votes', 0);
    }
}
