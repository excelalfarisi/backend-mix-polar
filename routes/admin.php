<?php

use App\Livewire\Admin\JobVerification;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\CustomerService;
use App\Livewire\Admin\Module;
use App\Livewire\Admin\RolesAccess;
use App\Livewire\Admin\FreelanceDisputes;
use App\Livewire\Admin\FreelancePayouts;
use App\Http\Controllers\FreelanceDisputeEvidenceController;
use Illuminate\Support\Facades\Route;

// Backward-compatible redirect for the previously generated relative sidebar URL.
Route::redirect('/admin/admin.dashboard', '/admin', 302)->name('admin.dashboard.legacy');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/customer-service', CustomerService::class)->name('customer-service');
    Route::get('/verifikasi-lowongan', JobVerification::class)
        ->name('job-verification');
    Route::get('/roles-hak-akses', RolesAccess::class)
        ->name('roles-access');
    Route::get('/moderasi-freelance', FreelanceDisputes::class)->name('freelance-disputes');
    Route::get('/pencairan-freelance', FreelancePayouts::class)->name('payouts');
    Route::get('/moderasi-freelance/bukti/{evidence}', [FreelanceDisputeEvidenceController::class, 'show'])
        ->whereNumber('evidence')->name('freelance-disputes.evidence');
    Route::get('/{section}', Module::class)
        ->whereIn('section', [
            'aktivitas-terbaru', 'notifikasi-sistem', 'mahasiswa-alumni', 'mitra-perusahaan',
            'laporan-komplain', 'data-administrator',
        ])->name('module');
});
