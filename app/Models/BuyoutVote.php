<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BuyoutVote extends Model
{
    use HasFactory;

    protected $fillable = [
        'buyout_proposal_id',
        'user_id',
        'vote',
        'weight',
    ];

    public function proposal()
    {
        return $this->belongsTo(BuyoutProposal::class, 'buyout_proposal_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}