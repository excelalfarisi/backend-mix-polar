<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Student\Dashboard;
use App\Livewire\Student\FreelanceMarketplace;
use App\Http\Controllers\FreelanceMarketplacePaymentController;
use App\Livewire\Student\Jobs;
use App\Livewire\Student\JobDetail as StudentJobDetail;
use App\Livewire\Student\JobOffers;
use App\Livewire\Student\Projects;
use App\Livewire\Student\ProjectDetail;
use App\Livewire\Student\ProjectHistory;
use App\Livewire\Student\Messages;
use App\Livewire\Student\Notifications;
use App\Livewire\Student\Account;
use App\Livewire\Student\PortfolioPublic;
use App\Livewire\Student\PortfolioCollection;
use App\Livewire\Student\PortfolioSubmissionResult;
use App\Http\Controllers\StudentPortfolioAssetController;
use App\Http\Controllers\StudentDocumentController;

/*
 * POLAR student pages.
 * Existing login flow/middleware will be attached when stakeholder authentication is completed.
 */
Route::prefix('mahasiswa')->name('student.')->middleware('polar.role.access')->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/freelance', FreelanceMarketplace::class)->name('freelance');
    Route::post('/freelance-marketplace/{order}/checkout', [FreelanceMarketplacePaymentController::class, 'checkoutStudent'])
        ->whereNumber('order')->name('freelance.checkout');
    Route::get('/lowongan', Jobs::class)->name('jobs');
    Route::get('/lowongan/{job}', StudentJobDetail::class)->whereNumber('job')->name('job-detail');
    // Legacy URL retained as a smart redirect: work offers are in Lowongan,
    // while company freelance project offers are shown in Freelance.
    Route::get('/penawaran', function () {
        return redirect()->route('student.jobs');
    })->name('job-offers');
    Route::get('/proyek', Projects::class)->name('projects');
    Route::get('/proyek/riwayat', ProjectHistory::class)->name('project-history');
    Route::get('/proyek/{order}', ProjectDetail::class)->whereNumber('order')->name('project-detail');
    Route::get('/pesan', Messages::class)->name('messages');
    Route::get('/notifikasi', Notifications::class)->name('notifications');
    Route::get('/akun', Account::class)->name('account');
    Route::get('/dokumen/cv', [StudentDocumentController::class, 'downloadCv'])->name('cv.download');

    // Portfolio screens: private assets are owner-checked; public pages require PUBLISHED status.
    Route::get('/portofolio/{portfolio}/thumbnail', [StudentPortfolioAssetController::class, 'thumbnail'])
        ->whereNumber('portfolio')->name('portfolio.thumbnail');
    Route::get('/portofolio/{portfolio}/revisi/{revision}/thumbnail', [StudentPortfolioAssetController::class, 'revisionThumbnail'])
        ->whereNumber('portfolio')->whereNumber('revision')->name('portfolio.revision-thumbnail');
    Route::get('/portofolio/{portfolio}/gambar/{media}', [StudentPortfolioAssetController::class, 'media'])
        ->whereNumber('portfolio')->whereNumber('media')->name('portfolio.media');
    Route::get('/portofolio/{portfolio}/laporan', [StudentPortfolioAssetController::class, 'report'])
        ->whereNumber('portfolio')->name('portfolio.report');
    Route::get('/portofolio/{portfolio}/hasil/{type}', PortfolioSubmissionResult::class)
        ->whereNumber('portfolio')->where('type', 'submitted|updated')->name('portfolio.result');

    // Public collection for one student. Keep this separate from the numeric
    // /portofolio/{portfolio} detail route and available without portfolio-module login.
    Route::get('/portofolio/mahasiswa/{student}', PortfolioCollection::class)
        ->where('student', '[A-Za-z0-9_-]+')->name('portfolio.collection');

    Route::get('/portofolio/{portfolio}', PortfolioPublic::class)
        ->whereNumber('portfolio')->name('portfolio.public');
});
