<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Models\BankAccount;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name', 'email', 'password', 'balance', 'is_admin', 
    'phone', 'dob', 'country', 'address', 'role',
    'kyc_status', 'identity_verified', 'address_verified', 
    'selfie_verified', 'accredited_investor', 'stripe_account_id',
    'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at',
])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'balance' => 'decimal:2',
            'is_admin' => 'boolean',
            'dob' => 'date',
        ];
    }

    /**
     * Get the user's investment holdings.
     */
    public function holdings(): HasMany
    {
        return $this->hasMany(Holding::class);
    }

    /**
     * Get the user's financial transactions.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }

    public function isManager(): bool
    {
        return $this->isAdmin() && $this->role === 'manager';
    }

    public function isAccountant(): bool
    {
        return $this->isAdmin() && $this->role === 'accountant';
    }

    public function isOperator(): bool
    {
        return $this->isAdmin() && $this->role === 'operator';
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /**
     * Get all assets on the user's watchlist.
     */
    public function watchlist(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'watchlists');
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    public function operatedAssets(): HasMany
    {
        return $this->hasMany(Asset::class, 'operator_id');
    }
}