<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\PreregisterController;
use App\Http\Controllers\TradeController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\SecondaryMarketController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\WithdrawalController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\BuyoutController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\OperatorController;
use App\Http\Middleware\EnsureOperator;

// ==================================================
// PUBLIC ROUTES
// ==================================================

Route::get('/', function () {
    return view('welcome');
});

// ==================================================
// GUEST ROUTES
// ==================================================

Route::middleware('guest')->group(function () {

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
        ->name('password.request');

    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
        ->name('password.email');

    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])
        ->name('password.reset');

    Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword'])
        ->name('password.update');

    Route::get('/preregister', [PreregisterController::class, 'create'])
        ->name('preregister');

    Route::post('/preregister', [PreregisterController::class, 'store'])
        ->name('preregister.store');

    Route::get('/login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/two-factor-challenge', fn () => view('auth.two-factor-challenge'))
        ->name('two-factor.login');

    Route::post('/two-factor-challenge', [AuthenticatedSessionController::class, 'verifyTwoFactor']);

    Route::get('/register', function () {
        return view('auth.register');
    })->name('register');

    Route::post('/register', [RegisteredUserController::class, 'store']);
});

// ==================================================
// STRIPE WEBHOOK
// ==================================================

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])
    ->name('stripe.webhook');

// ==================================================
// DOCUMENT DOWNLOAD
// Authenticated + verified users
// Access authorization handled inside controller
// ==================================================

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');

});

// ==================================================
// OPERATOR AREA
// Only users with role = operator
// ==================================================

Route::middleware(['auth', 'verified', EnsureOperator::class])
    ->prefix('operator')
    ->name('operator.')
    ->group(function () {

        Route::get('/', [OperatorController::class, 'index'])
            ->name('index');

        Route::get('/assets/{asset}', [OperatorController::class, 'show'])
            ->name('assets.show');

        Route::post('/assets/{asset}/documents', [OperatorController::class, 'upload'])
            ->name('documents.upload');

        Route::delete('/documents/{document}', [OperatorController::class, 'destroy'])
            ->name('documents.destroy');

    });

// ==================================================
// AUTHENTICATED ROUTES
// ==================================================

Route::middleware('auth')->group(function () {

    // Authentication & Verification Management

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');

    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:5,1')
        ->name('verification.send');

    // General Account & Dashboard

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/account', [AccountController::class, 'index'])
        ->name('account.index');

    Route::put('/account/profile', [AccountController::class, 'updateProfile'])
        ->name('account.profile');

    Route::put('/account/password', [AccountController::class, 'updatePassword'])
        ->name('account.password');

    Route::delete('/account/session/{id}', [AccountController::class, 'logoutSession'])
        ->name('account.session.destroy');

    Route::get('/market', [MarketController::class, 'index'])
        ->name('market');

    Route::get('/asset/{asset}', [AssetController::class, 'show'])
        ->name('asset.show');

    Route::post('/asset/{asset}/watch', [AssetController::class, 'toggleWatch'])
        ->name('asset.watch');

    // Portfolio & Financial Tracking

    Route::get('/portfolio', [PortfolioController::class, 'index'])
        ->name('portfolio');

    Route::get('/income', [IncomeController::class, 'index'])
        ->name('income');

    Route::get('/activity', [ActivityController::class, 'index'])
        ->name('activity');

    // ==================================================
    // VERIFIED-ONLY FINANCIAL & TRADING ROUTES
    // ==================================================

    Route::middleware('verified')->group(function () {

        // Primary Market Trading

        Route::get('/trade/{asset}', [TradeController::class, 'show'])
            ->name('trade.show');

        Route::post('/trade/{asset}', [TradeController::class, 'store'])
            ->name('trade.store');

        // AI Assistant

        Route::get('/assistant', [ChatbotController::class, 'index'])
            ->name('chatbot.index');

        Route::post('/assistant/ask', [ChatbotController::class, 'ask'])
            ->middleware('throttle:15,1')
            ->name('chatbot.ask');

        // Secondary Market & Peer Listings

        Route::get('/secondary/asset/{asset}', [SecondaryMarketController::class, 'showAssetListings'])
            ->name('secondary.asset.show');

        Route::post('/secondary/asset/{asset}/buy', [SecondaryMarketController::class, 'buyFromMarket'])
            ->name('secondary.asset.buy');

        Route::get('/listings/create/{asset}', [ListingController::class, 'create'])
            ->name('listings.create');

        Route::post('/listings/store/{asset}', [ListingController::class, 'store'])
            ->name('listings.store');

        Route::post('/listings/{sellOrder}/cancel', [ListingController::class, 'cancel'])
            ->name('listings.cancel');

        // Deposits & Withdrawals

        Route::get('/deposit', [DepositController::class, 'show'])
            ->name('deposit.show');

        Route::post('/deposit/create-payment-intent', [DepositController::class, 'createPaymentIntent'])
            ->name('deposit.createPaymentIntent');

        Route::get('/withdraw', [WithdrawalController::class, 'show'])
            ->name('withdraw.show');

        Route::post('/withdraw', [WithdrawalController::class, 'process'])
            ->name('withdraw.process');

        // Corporate Buyouts

        Route::post('/buyout/{proposal}/vote', [BuyoutController::class, 'vote'])
            ->name('buyout.vote');

        // Stripe Onboarding, Identity & Accreditation

        Route::get('/account/stripe/onboarding', [AccountController::class, 'startStripeOnboarding'])
            ->name('account.stripe.onboarding');

        Route::get('/account/stripe/return', [AccountController::class, 'stripeOnboardingReturn'])
            ->name('account.stripe.return');

        Route::get('/account/stripe/refresh', [AccountController::class, 'stripeOnboardingRefresh'])
            ->name('account.stripe.refresh');

        Route::get('/account/identity/start', [AccountController::class, 'startIdentityVerification'])
            ->name('account.identity.start');

        Route::post('/account/accreditation', [AccountController::class, 'requestAccreditation'])
            ->name('account.accreditation');

        // Two-Factor Security Settings

        Route::get('/account/2fa/setup', [AccountController::class, 'showTwoFactorForm'])
            ->name('account.2fa.setup');

        Route::post('/account/2fa/enable', [AccountController::class, 'enableTwoFactor'])
            ->name('account.2fa.enable');

        Route::delete('/account/2fa/disable', [AccountController::class, 'disableTwoFactor'])
            ->name('account.2fa.disable');

    });

});

// ==================================================
// ADMIN AREA
// ==================================================

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {

        // --------------------------------------------------
        // MANAGERS & ACCOUNTANTS
        // --------------------------------------------------

        Route::middleware(['admin.role:manager,accountant'])->group(function () {

            Route::get('/', [AdminDashboardController::class, 'index'])
                ->name('dashboard');

            Route::post('/assets/distribute', [AdminDashboardController::class, 'distributeProfit'])
                ->name('assets.distribute');

        });

        // --------------------------------------------------
        // MANAGERS ONLY
        // --------------------------------------------------

        Route::middleware(['admin.role:manager'])->group(function () {

            Route::get('/assets/{asset}/edit', [AdminDashboardController::class, 'editAsset'])
                ->name('assets.edit');

            Route::put('/assets/{asset}', [AdminDashboardController::class, 'updateAsset'])
                ->name('assets.update');

            Route::post('/assets', [AdminDashboardController::class, 'storeAsset'])
                ->name('assets.store');

            Route::post('/buyouts/create', [AdminDashboardController::class, 'createBuyoutProposal'])
                ->name('buyout.create');

            Route::post('/buyouts/{proposal}/approve', [AdminDashboardController::class, 'approveBuyout'])
                ->name('buyout.approve');

            Route::post('/assets/{asset}/end-term', [AdminDashboardController::class, 'endTerm'])
                ->name('assets.endTerm');

            Route::put('/users/{user}/role', [AdminDashboardController::class, 'updateUserRole'])
                ->name('users.role');

            // Document Review (Managers Only)

            Route::post('/documents/{document}/review', [DocumentController::class, 'review'])
                ->name('documents.review');

        });

    });
