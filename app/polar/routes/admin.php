<?php

use App\Http\Controllers\AdminStudentDocumentController;
use App\Livewire\Admin\CompanyDetail;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\FreelancePayouts;
use App\Livewire\Admin\IssueReports;
use App\Livewire\Admin\JobVerification;
use App\Livewire\Admin\Module;
use App\Livewire\Admin\ReporterChat;
use App\Livewire\Admin\RolesAccess;
use App\Livewire\Admin\StudentDetail;
use Illuminate\Support\Facades\Route;

// Backward-compatible redirect for the previously generated relative sidebar URL.
Route::redirect('/admin/admin.dashboard', '/admin', 302)->name('admin.dashboard.legacy');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/freelance-payouts', FreelancePayouts::class)->name('payouts');
    Route::get('/laporan-komplain', IssueReports::class)->name('reports');
    Route::get('/chat-pelapor', ReporterChat::class)->name('reporter-chat');
    Route::get('/roles-hak-akses', RolesAccess::class)->name('roles');
    Route::get('/verifikasi-lowongan', JobVerification::class)->name('job-verification');

    // Student/company detail routes used by the new Admin directory views.
    Route::get('/mahasiswa/{studentId}/detail', StudentDetail::class)->name('students.show');
    Route::get('/mahasiswa/{student}/documents/{document}', [AdminStudentDocumentController::class, 'show'])
        ->whereNumber('document')->name('students.document');
    Route::get('/mahasiswa/{student}/cv', [AdminStudentDocumentController::class, 'cv'])
        ->name('students.cv');
    Route::get('/mahasiswa/{student}/portfolios/{portfolio}/report', [AdminStudentDocumentController::class, 'portfolioReport'])
        ->whereNumber('portfolio')->name('students.portfolio-report');
    Route::get('/perusahaan/{id}/detail', CompanyDetail::class)->whereNumber('id')->name('companies.show');

    // Keep the existing generic admin module pages, including Security & Backup.
    Route::get('/{section}', Module::class)
        ->whereIn('section', [
            'aktivitas-terbaru', 'notifikasi-sistem', 'mahasiswa-alumni', 'mitra-perusahaan',
            'laporan-komplain', 'chat-pelapor', 'data-administrator',
            'keamanan-backup',
        ])->name('module');
});
