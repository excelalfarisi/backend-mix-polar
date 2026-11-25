<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Client\Account;
use App\Livewire\Client\Dashboard;
use App\Livewire\Client\Freelance;
use App\Http\Controllers\FreelanceMarketplacePaymentController;
use App\Livewire\Client\Messages;
use App\Livewire\Client\Notifications;
use App\Livewire\Client\Support;
use App\Livewire\Client\Transactions;

Route::prefix('klien')->name('client.')->middleware('polar.role.access')->group(function (): void {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/freelance', Freelance::class)->name('freelance');
    Route::post('/freelance-marketplace/{order}/checkout', [FreelanceMarketplacePaymentController::class, 'checkoutClient'])
        ->whereNumber('order')->name('freelance.checkout');
    Route::get('/pesanan-transaksi', Transactions::class)->name('orders');
    Route::get('/pesan', Messages::class)->name('messages');
    Route::get('/notifikasi', Notifications::class)->name('notifications');
    Route::get('/akun', Account::class)->name('account');
    Route::get('/bantuan', Support::class)->name('support');
});
