<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Api\ApiMarketController;
use App\Http\Controllers\Api\ApiPortfolioController;
use App\Http\Controllers\Api\ApiAccountController;
use App\Http\Controllers\Api\ApiIncomeController;
use App\Http\Controllers\Api\ApiAssetController;
use App\Http\Controllers\Api\ApiSecondaryMarketController;
use App\Http\Controllers\Api\ApiListingController;
use App\Http\Controllers\Api\ApiTradeController;
use App\Http\Controllers\Api\ApiDashboardController;
use App\Http\Controllers\Api\ApiWithdrawalController;
use App\Http\Controllers\Api\ApiBuyoutController;

Route::middleware('throttle:4,1')->group(function () {
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {

    // ==========================================
    // 🔓 UNVERIFIED-ALLOWED ROUTES (Matches web.php)
    // ==========================================
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::post('/email/verification-notification', function (Request $request) {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified.']);
        }

        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Verification link sent!']);
    })->middleware('throttle:5,1');

    // Browsing, Portfolio & Read-Only Tracking
    Route::get('/market', [ApiMarketController::class, 'index']);
    Route::get('/dashboard', [ApiDashboardController::class, 'index']);
    Route::get('/portfolio', [ApiPortfolioController::class, 'index']);
    Route::get('/income', [ApiIncomeController::class, 'index']);
    Route::get('/assets/{asset}', [ApiAssetController::class, 'show']);
    Route::post('/assets/{asset}/watchlist', [ApiAssetController::class, 'toggleWatch']);

    // General Account Management
    Route::prefix('account')->group(function () {
        Route::get('/', [ApiAccountController::class, 'index']);
        Route::put('/profile', [ApiAccountController::class, 'updateProfile']);

        Route::middleware('throttle:3,1')->group(function () {
            Route::put('/password', [ApiAccountController::class, 'updatePassword']);
        });

        Route::delete('/sessions/{id}', [ApiAccountController::class, 'logoutSession']);
    });

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);

    // ==========================================
    // 🔒 VERIFIED-ONLY FINANCIAL & TRADING GROUP
    // ==========================================
    Route::middleware('verified')->group(function () {

        // Primary Market Trading
        Route::get('/trade/{asset}', [ApiTradeController::class, 'show']);

        // Secondary Market & Peer Listings
        Route::get('/secondary/asset/{asset}', [ApiSecondaryMarketController::class, 'showAssetListings']);
        Route::get('/listings/create/{asset}', [ApiListingController::class, 'create']);
        Route::post('/listings/{sellOrder}/cancel', [ApiListingController::class, 'cancel']);

        // Withdrawals
        Route::get('/withdrawal', [ApiWithdrawalController::class, 'index']);

        // Rate-Limited Financial Mutations (11/min)
        Route::middleware('throttle:11,1')->group(function () {
            Route::post('/buyouts/{proposal}/vote', [ApiBuyoutController::class, 'vote']);
            Route::post('/secondary/asset/{asset}/buy', [ApiSecondaryMarketController::class, 'buyFromMarket']);
            Route::post('/listings/store/{asset}', [ApiListingController::class, 'store']);
            Route::post('/trade/{asset}', [ApiTradeController::class, 'store']);
            Route::post('/withdrawal', [ApiWithdrawalController::class, 'process']);
        });

        // Bank, Stripe Payouts, KYC Identity, Accreditation & 2FA
        Route::prefix('account')->group(function () {
            Route::post('/bank', [ApiAccountController::class, 'storeBank']);
            Route::post('/stripe/onboarding', [ApiAccountController::class, 'startStripeOnboarding']);
            Route::get('/stripe/status', [ApiAccountController::class, 'refreshStripePayoutStatus']);
            Route::post('/verify/identity', [ApiAccountController::class, 'startIdentityVerification']);
            Route::post('/2fa/enable', [ApiAccountController::class, 'enableTwoFactor']);
            Route::post('/2fa/disable', [ApiAccountController::class, 'disableTwoFactor']);
            Route::post('/accreditation', [ApiAccountController::class, 'requestAccreditation']);
        });
    });
});