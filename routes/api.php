<?php

use App\Http\Controllers\Api\V1\Admin\AdminController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Chat\ChatController;
use App\Http\Controllers\Api\V1\Report\ReportController;
use App\Http\Controllers\Api\V1\Client\ClientController;
use App\Http\Controllers\Api\V1\Company\CompanyController;
use App\Http\Controllers\Api\V1\Marketplace\MarketplaceController;
use App\Http\Controllers\Api\V1\Shared\NotificationController;
use App\Http\Controllers\Api\V1\Shared\ProfileController;
use App\Http\Controllers\Api\V1\Student\StudentController;
use App\Http\Controllers\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->middleware('throttle:10,1')->group(function (): void {
        Route::post('register', [AuthController::class, 'register'])->middleware('throttle:5,1');
        Route::post('verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:10,1');
        Route::post('resend-otp', [AuthController::class, 'resendOtp'])->middleware('throttle:5,1');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('resend-reset-otp', [AuthController::class, 'resendResetOtp'])->middleware('throttle:5,1');
        Route::post('verify-reset-otp', [AuthController::class, 'verifyResetOtp'])->middleware('throttle:10,1');
        Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    });

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::prefix('auth')->group(function (): void {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::post('logout-all', [AuthController::class, 'logoutAll']);
            Route::get('me', [AuthController::class, 'me']);
            Route::post('refresh-profile', [AuthController::class, 'refreshProfile']);
        });

        Route::prefix('profile')->group(function (): void {
            Route::patch('/', [ProfileController::class, 'update']);
            Route::put('password', [ProfileController::class, 'updatePassword']);
            Route::post('avatar', [ProfileController::class, 'uploadAvatar']);
        });

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->whereNumber('notification');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);

        Route::prefix('chat')->group(function (): void {
            Route::get('conversations', [ChatController::class, 'index']);
            Route::post('conversations', [ChatController::class, 'start']);
            Route::get('conversations/{conversation}/messages', [ChatController::class, 'messages'])->whereNumber('conversation');
            Route::post('conversations/{conversation}/messages', [ChatController::class, 'send'])->whereNumber('conversation');
            Route::post('conversations/{conversation}/read', [ChatController::class, 'markRead'])->whereNumber('conversation');
            Route::get('unread-count', [ChatController::class, 'unreadCount']);
        });

        Route::get('me/reports', [ReportController::class, 'mine']);
        Route::post('reports', [ReportController::class, 'store']);
        Route::get('reports/{id}', [ReportController::class, 'show'])->whereNumber('id');
        Route::patch('reports/{id}/cancel', [ReportController::class, 'cancel'])->whereNumber('id');

        Route::get('marketplace/services', [MarketplaceController::class, 'services']);
        Route::get('marketplace/services/{service}', [MarketplaceController::class, 'service'])->whereNumber('service');
        Route::get('marketplace/orders', [MarketplaceController::class, 'myOrders']);
        Route::get('marketplace/orders/{order}', [MarketplaceController::class, 'order'])->whereNumber('order');
        Route::get('marketplace/orders/{order}/payment-status', [MarketplaceController::class, 'paymentStatus'])->whereNumber('order');
        Route::post('marketplace/orders/{order}/approve', [MarketplaceController::class, 'approveOrder'])->whereNumber('order');
        Route::post('marketplace/orders/{order}/revision', [MarketplaceController::class, 'revisionOrder'])->whereNumber('order');
        Route::post('marketplace/orders/{order}/cancel', [MarketplaceController::class, 'cancelOrder'])->whereNumber('order');
        Route::post('marketplace/orders/{order}/review', [MarketplaceController::class, 'reviewOrder'])->whereNumber('order');
        Route::get('marketplace/transactions', [MarketplaceController::class, 'transactions']);

        Route::middleware('polar.api.role:STUDENT')->prefix('student')->group(function (): void {
            Route::get('dashboard', [StudentController::class, 'dashboard']);
            Route::get('profile', [StudentController::class, 'profile']);
            Route::patch('profile', [StudentController::class, 'updateProfile']);
            Route::get('jobs', [StudentController::class, 'jobs']);
            Route::get('jobs/{job}', [StudentController::class, 'jobDetail'])->whereNumber('job');
            Route::post('jobs/{job}/apply', [StudentController::class, 'applyJob'])->whereNumber('job');
            Route::get('applications', [StudentController::class, 'applications']);
            Route::get('applications/{application}', [StudentController::class, 'showApplication'])->whereNumber('application');
            Route::get('portfolios', [StudentController::class, 'portfolios']);
            Route::post('portfolios', [StudentController::class, 'createPortfolio']);
            Route::get('portfolios/{portfolio}', [StudentController::class, 'showPortfolio'])->whereNumber('portfolio');
            Route::put('portfolios/{portfolio}', [StudentController::class, 'updatePortfolio'])->whereNumber('portfolio');
            Route::delete('portfolios/{portfolio}', [StudentController::class, 'deletePortfolio'])->whereNumber('portfolio');
            Route::get('offers', [StudentController::class, 'offers']);
            Route::post('offers/{offer}/respond', [StudentController::class, 'respondOffer'])->whereNumber('offer');
            Route::get('orders', [StudentController::class, 'orders']);
            Route::get('orders/{order}', [StudentController::class, 'showOrder'])->whereNumber('order');
            Route::post('orders/{order}/accept', [StudentController::class, 'acceptOrder'])->whereNumber('order');
            Route::post('orders/{order}/decline', [StudentController::class, 'declineOrder'])->whereNumber('order');
            Route::post('orders/{order}/deliver', [StudentController::class, 'deliverOrder'])->whereNumber('order');
            Route::get('documents', [StudentController::class, 'documents']);
            Route::post('documents', [StudentController::class, 'uploadDocument']);
            Route::get('payout-accounts', [StudentController::class, 'payoutAccounts']);
            Route::post('payout-accounts', [StudentController::class, 'createPayoutAccount']);
            Route::delete('payout-accounts/{account}', [StudentController::class, 'deletePayoutAccount'])->whereNumber('account');
            Route::get('issue-reports', [StudentController::class, 'issueReports']);
            Route::post('issue-reports', [StudentController::class, 'createIssueReport']);
            Route::get('chat-contacts', [StudentController::class, 'chatContacts']);
            Route::post('cv', [StudentController::class, 'uploadCv']);
            Route::post('marketplace/orders', [MarketplaceController::class, 'createOrder']);
            Route::post('marketplace/orders/{order}/checkout', [MarketplaceController::class, 'checkout'])->whereNumber('order');
        });

        Route::middleware('polar.api.role:CLIENT')->prefix('client')->group(function (): void {
            Route::get('dashboard', [ClientController::class, 'dashboard']);
            Route::get('profile', [ClientController::class, 'profile']);
            Route::patch('profile', [ClientController::class, 'updateProfile']);
            Route::get('talents', [ClientController::class, 'talents']);
            Route::get('orders', [ClientController::class, 'orders']);
            Route::post('marketplace/orders', [MarketplaceController::class, 'createOrder']);
            Route::post('marketplace/orders/{order}/checkout', [MarketplaceController::class, 'checkout'])->whereNumber('order');
        });

        Route::middleware('polar.api.role:COMPANY')->prefix('company')->group(function (): void {
            Route::get('dashboard', [CompanyController::class, 'dashboard']);
            Route::get('profile', [CompanyController::class, 'profile']);
            Route::patch('profile', [CompanyController::class, 'updateProfile']);
            Route::post('documents', [CompanyController::class, 'uploadDocument']);
            Route::get('job-categories', [CompanyController::class, 'jobCategories']);
            Route::get('jobs', [CompanyController::class, 'jobs']);
            Route::post('jobs', [CompanyController::class, 'createJob']);
            Route::get('jobs/{job}', [CompanyController::class, 'jobDetail'])->whereNumber('job');
            Route::put('jobs/{job}', [CompanyController::class, 'updateJob'])->whereNumber('job');
            Route::patch('jobs/{job}/status', [CompanyController::class, 'updateJobStatus'])->whereNumber('job');
            Route::delete('jobs/{job}', [CompanyController::class, 'deleteJob'])->whereNumber('job');
            Route::get('jobs/{job}/applications', [CompanyController::class, 'jobApplications'])->whereNumber('job');
            Route::get('applications/{application}', [CompanyController::class, 'showApplication'])->whereNumber('application');
            Route::patch('applications/{application}/status', [CompanyController::class, 'updateApplicationStatus'])->whereNumber('application');
            Route::get('talents', [CompanyController::class, 'talents']);
            Route::get('talents/{student}', [CompanyController::class, 'showTalent']);
            Route::post('talents/{student}/toggle-save', [CompanyController::class, 'toggleSaveTalent']);
            Route::post('talents/{student}/offer', [CompanyController::class, 'sendTalentOffer']);
            Route::post('marketplace/orders', [MarketplaceController::class, 'createOrder']);
            Route::post('marketplace/orders/{order}/checkout', [MarketplaceController::class, 'checkout'])->whereNumber('order');
        });

        Route::middleware('polar.api.role:ADMIN')->prefix('admin')->group(function (): void {
            Route::get('dashboard', [AdminController::class, 'dashboard']);
            Route::get('users', [AdminController::class, 'users']);
            Route::patch('users/{user}/account-status', [AdminController::class, 'updateAccountStatus'])->whereNumber('user');
        });
    });

    Route::post('payments/midtrans/notification', [MidtransWebhookController::class, 'handle']);
});
