<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CompanyApplicantDocumentController;
use App\Http\Controllers\CompanyTalentDocumentController;
use App\Livewire\Company\ApplicantReview;
use App\Livewire\Company\CreateJob;
use App\Livewire\Company\Dashboard;
use App\Livewire\Company\FreelanceMarketplace;
use App\Http\Controllers\FreelanceMarketplacePaymentController;
use App\Livewire\Company\JobManagement;
use App\Livewire\Company\JobPublished;
use App\Livewire\Company\Module;
use App\Livewire\Company\Messages;
use App\Livewire\Company\TalentProfile;
use App\Livewire\Company\TalentOffer;

/* Company portal: all vacancy and applicant pages are scoped to the signed-in company. */
Route::prefix('perusahaan')->name('company.')->middleware('polar.role.access')->group(function (): void {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/freelance', FreelanceMarketplace::class)->name('freelance');
    Route::post('/freelance-marketplace/{order}/checkout', [FreelanceMarketplacePaymentController::class, 'checkoutCompany'])
        ->whereNumber('order')->name('freelance.checkout');

    // Recruitment workflow: management -> applicant queue -> applicant document review.
    Route::get('/lowongan', JobManagement::class)->name('jobs.management');
    Route::get('/lowongan/tambah', CreateJob::class)->name('jobs.create');
    Route::get('/lowongan/{job}/perbaiki', CreateJob::class)->whereNumber('job')->name('jobs.edit');
    Route::get('/lowongan/{job}/publikasi-sukses', JobPublished::class)->whereNumber('job')->name('jobs.success');
    Route::get('/lowongan/{job}/pelamar', ApplicantReview::class)->whereNumber('job')->name('applicants.index');
    Route::get('/lowongan/{job}/pelamar/{application}', ApplicantReview::class)
        ->whereNumber('job')->whereNumber('application')->name('applicants.show');
    Route::get('/lamaran/{application}/dokumen/{type}/{document?}', [CompanyApplicantDocumentController::class, 'show'])
        ->whereNumber('application')->whereIn('type', ['cv', 'document'])->whereNumber('document')
        ->name('applicants.document');

    // Talent search: profile, verified documents, and a formal employment offer.
    Route::get('/talenta/{student}/cv', [CompanyTalentDocumentController::class, 'cv'])->name('talents.cv');
    Route::get('/talenta/{student}/dokumen/{document}', [CompanyTalentDocumentController::class, 'show'])
        ->whereNumber('document')->name('talents.document');
    Route::get('/talenta/{student}/penawaran', TalentOffer::class)->name('talents.offer');
    Route::get('/talenta/{student}', TalentProfile::class)->name('talents.profile');

    // Shared real-time-style inbox, backed by the same conversation tables as students.
    Route::get('/pesan', Messages::class)->name('messages');

    // Remaining company modules keep their existing navigation shell.
    Route::get('/{section}', Module::class)
        ->whereIn('section', ['lowongan', 'talenta', 'pesan', 'notifikasi', 'profil', 'bantuan'])
        ->name('module');
});
