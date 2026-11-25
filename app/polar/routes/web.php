<?php

use App\Http\Controllers\ClientPaymentController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\FreelanceMarketplaceDeliveryController;
use Illuminate\Support\Facades\Route;

// Existing POLAR role portals (student/company marketplace routes are registered in these files).
require __DIR__.'/student.php';
require __DIR__.'/company.php';
require __DIR__.'/client.php';
require __DIR__.'/admin.php';

// Existing client checkout: return a Snap token for the in-page popup.
Route::post(
    '/klien/pembayaran/{order}/checkout',
    [ClientPaymentController::class, 'checkout']
)->whereNumber('order')
 ->name('client.payments.checkout')
 ->middleware('polar.role.access');

// Private delivery files: only the provider student and the order's buyer can download.
Route::get(
    '/freelance-marketplace/deliveries/{delivery}/download',
    [FreelanceMarketplaceDeliveryController::class, 'download']
)->whereNumber('delivery')->name('freelance-marketplace.deliveries.download');

// Midtrans server-to-server notification endpoint.
Route::post(
    '/midtrans/notification',
    [MidtransWebhookController::class, 'handle']
)->name('midtrans.notification');

// Shared stakeholder login + separate administrator login.
require __DIR__.'/portal-login.php';

require __DIR__.'/portal-logout.php';
