<?php

use App\Http\Controllers\ClientPaymentController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\FreelanceMarketplaceDeliveryController;
use App\Http\Controllers\StudentProfilePhotoController;
use App\Http\Controllers\StudentPublicDocumentController;
use App\Http\Controllers\CompanyLogoController;
use App\Http\Controllers\CompanyLegalDocumentController;
use App\Http\Controllers\StakeholderProfilePhotoController;
use App\Livewire\Student\FreelancerPublicProfile;
use App\Livewire\Shared\StakeholderPublicProfile;
use App\Http\Controllers\StudentPortfolioAssetController;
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

// Legal documents are uploaded independently of the Livewire company-profile save form.
Route::post('/perusahaan/dokumen-legalitas', [CompanyLegalDocumentController::class, 'store'])
    ->name('company.legal-documents.store');

// All stakeholder roles can view company legal PDFs. Local demo mode is also supported.
Route::get('/perusahaan/{company}/dokumen-legalitas/{document}', [CompanyLegalDocumentController::class, 'show'])
    ->whereNumber('company')->whereNumber('document')
    ->name('company.legal-documents.show');

// Public company logos are streamed from the public disk; no storage symlink is required.
Route::get('/company-logo/{company}', [CompanyLogoController::class, 'show'])
    ->whereNumber('company')->name('company.logo.show');

// Public student profile photos are streamed from the public disk (independent of APP_URL/storage symlink).
Route::get('/student-profile-photo/{student}', [StudentProfilePhotoController::class, 'show'])
    ->where('student', '[A-Za-z0-9_-]+')->name('student.profile-photo');

// Public account avatars for clients and company recruiters. Only the explicitly
// stored profile_photo field is streamed; company logos remain separate.
Route::get('/client-profile-photo/{client}', [StakeholderProfilePhotoController::class, 'client'])
    ->where('client', '[A-Za-z0-9_-]+')->name('client.profile-photo');
Route::get('/company-account-photo/{company}/{user}', [StakeholderProfilePhotoController::class, 'company'])
    ->where(['company' => '[0-9]+', 'user' => '[0-9]+'])->name('company.account-photo');

// Student CV is shared through the same public profile endpoint for POLAR stakeholders.
Route::get('/freelancer/{student}/cv', [StudentPublicDocumentController::class, 'cv'])
    ->where('student', '[A-Za-z0-9_-]+')->name('freelancer.cv');

// Public freelancer profiles and published portfolio covers are visible to every marketplace stakeholder.
Route::get('/freelancer/{student}', FreelancerPublicProfile::class)
    ->where('student', '[A-Za-z0-9_-]+')->name('freelancer.public');

// Public account profiles for clients and company PIC/recruiters.
Route::get('/profil/{role}/{user}', StakeholderPublicProfile::class)
    ->where('role', 'client|company')
    ->whereNumber('user')
    ->name('stakeholder.public-profile');
Route::get('/freelancer/portfolio/{portfolio}/thumbnail', [StudentPortfolioAssetController::class, 'thumbnail'])
    ->whereNumber('portfolio')->name('freelancer.portfolio-thumbnail');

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
