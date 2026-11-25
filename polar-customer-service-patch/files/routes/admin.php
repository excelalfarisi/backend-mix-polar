<?php

use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Messages;
use App\Livewire\Admin\CustomerService;
use App\Livewire\Admin\Module;
use Illuminate\Support\Facades\Route;

// Backward-compatible redirect for the previously generated relative sidebar URL.
Route::redirect('/admin/admin.dashboard', '/admin', 302)->name('admin.dashboard.legacy');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/chat-pelapor', Messages::class)->name('chat');
    Route::get('/customer-service', CustomerService::class)->name('customer-service');
    Route::get('/{section}', Module::class)
        ->whereIn('section', [
            'aktivitas-terbaru', 'notifikasi-sistem', 'mahasiswa-alumni', 'mitra-perusahaan',
            'verifikasi-lowongan', 'laporan-komplain', 'data-administrator',
            'roles-hak-akses', 'keamanan-backup',
        ])->name('module');
});
