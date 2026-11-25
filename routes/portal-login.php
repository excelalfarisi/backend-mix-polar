<?php

use App\Http\Controllers\PortalLoginController;
use App\Http\Controllers\ClientAuthController;
use App\Http\Controllers\StudentAuthController;
use App\Http\Controllers\CompanyAuthController;
use Illuminate\Support\Facades\Route;

// Shared stakeholder login UI. All three routes render the same Blade template.
// Keep the existing home redirect in routes/web.php.
Route::get('/login', [PortalLoginController::class, 'showDefault'])->name('login');

Route::get('/login/mahasiswa', [PortalLoginController::class, 'showStudent'])->name('login.student');
Route::post('/login/mahasiswa', [PortalLoginController::class, 'authenticateStudent'])
    ->middleware('throttle:5,1')->name('login.student.authenticate');

Route::get('/login/klien', [PortalLoginController::class, 'showClient'])->name('login.client');
Route::post('/login/klien', [PortalLoginController::class, 'authenticateClient'])
    ->middleware('throttle:5,1')->name('login.client.authenticate');

Route::get('/login/perusahaan', [PortalLoginController::class, 'showCompany'])->name('login.company');
Route::post('/login/perusahaan', [PortalLoginController::class, 'authenticateCompany'])
    ->middleware('throttle:5,1')->name('login.company.authenticate');

// Administrator login is intentionally separate from stakeholder login.
Route::get('/admin/login', [PortalLoginController::class, 'showAdmin'])->name('admin.login');
Route::post('/admin/login', [PortalLoginController::class, 'authenticateAdmin'])
    ->middleware('throttle:5,1')->name('admin.login.authenticate');


// Client account registration and password recovery flow.
Route::get('/daftar/klien', [ClientAuthController::class, 'showRegister'])->name('register.client');
Route::post('/daftar/klien', [ClientAuthController::class, 'register'])
    ->middleware('throttle:5,1')->name('register.client.store');

Route::get('/pemulihan/klien/email', [ClientAuthController::class, 'showForgotEmail'])
    ->name('client.password.request.email');
Route::post('/pemulihan/klien/email', [ClientAuthController::class, 'sendEmailOtp'])
    ->middleware('throttle:5,1')->name('client.password.email');

Route::get('/pemulihan/klien/whatsapp', [ClientAuthController::class, 'showForgotWhatsapp'])
    ->name('client.password.request.whatsapp');
Route::post('/pemulihan/klien/whatsapp', [ClientAuthController::class, 'sendWhatsappOtp'])
    ->middleware('throttle:5,1')->name('client.password.whatsapp');

Route::get('/pemulihan/klien/otp', [ClientAuthController::class, 'showOtp'])
    ->name('client.password.otp');
Route::post('/pemulihan/klien/otp', [ClientAuthController::class, 'verifyOtp'])
    ->middleware('throttle:10,1')->name('client.password.otp.verify');
Route::post('/pemulihan/klien/otp/kirim-ulang', [ClientAuthController::class, 'resendOtp'])
    ->middleware('throttle:5,1')->name('client.password.otp.resend');

Route::get('/pemulihan/klien/kata-sandi-baru', [ClientAuthController::class, 'showResetPassword'])
    ->name('client.password.reset');
Route::post('/pemulihan/klien/kata-sandi-baru', [ClientAuthController::class, 'updatePassword'])
    ->middleware('throttle:5,1')->name('client.password.update');


// Student account registration and password recovery flow.
Route::get('/daftar/mahasiswa', [StudentAuthController::class, 'showRegister'])->name('register.student');
Route::post('/daftar/mahasiswa', [StudentAuthController::class, 'register'])
    ->middleware('throttle:5,1')->name('register.student.store');

Route::get('/pemulihan/mahasiswa/email', [StudentAuthController::class, 'showForgotEmail'])
    ->name('student.password.request.email');
Route::post('/pemulihan/mahasiswa/email', [StudentAuthController::class, 'sendEmailOtp'])
    ->middleware('throttle:5,1')->name('student.password.email');

Route::get('/pemulihan/mahasiswa/whatsapp', [StudentAuthController::class, 'showForgotWhatsapp'])
    ->name('student.password.request.whatsapp');
Route::post('/pemulihan/mahasiswa/whatsapp', [StudentAuthController::class, 'sendWhatsappOtp'])
    ->middleware('throttle:5,1')->name('student.password.whatsapp');

Route::get('/pemulihan/mahasiswa/otp', [StudentAuthController::class, 'showOtp'])
    ->name('student.password.otp');
Route::post('/pemulihan/mahasiswa/otp', [StudentAuthController::class, 'verifyOtp'])
    ->middleware('throttle:10,1')->name('student.password.otp.verify');
Route::post('/pemulihan/mahasiswa/otp/kirim-ulang', [StudentAuthController::class, 'resendOtp'])
    ->middleware('throttle:5,1')->name('student.password.otp.resend');

Route::get('/pemulihan/mahasiswa/kata-sandi-baru', [StudentAuthController::class, 'showResetPassword'])
    ->name('student.password.reset');
Route::post('/pemulihan/mahasiswa/kata-sandi-baru', [StudentAuthController::class, 'updatePassword'])
    ->middleware('throttle:5,1')->name('student.password.update');


// Company partner registration, email verification, and password recovery.
Route::get('/daftar/perusahaan', [CompanyAuthController::class, 'showRegister'])->name('register.company');
Route::post('/daftar/perusahaan', [CompanyAuthController::class, 'register'])
    ->middleware('throttle:5,1')->name('register.company.store');
Route::get('/verifikasi/perusahaan/otp', [CompanyAuthController::class, 'showRegistrationOtp'])
    ->name('company.registration.otp');
Route::post('/verifikasi/perusahaan/otp', [CompanyAuthController::class, 'verifyRegistrationOtp'])
    ->middleware('throttle:10,1')->name('company.registration.otp.verify');
Route::post('/verifikasi/perusahaan/otp/kirim-ulang', [CompanyAuthController::class, 'resendRegistrationOtp'])
    ->middleware('throttle:3,1')->name('company.registration.otp.resend');

Route::get('/pemulihan/perusahaan', [CompanyAuthController::class, 'showForgotPassword'])
    ->name('company.password.request');
Route::post('/pemulihan/perusahaan', [CompanyAuthController::class, 'sendPasswordOtp'])
    ->middleware('throttle:5,1')->name('company.password.email');
Route::get('/pemulihan/perusahaan/otp', [CompanyAuthController::class, 'showPasswordOtp'])
    ->name('company.password.otp');
Route::post('/pemulihan/perusahaan/otp', [CompanyAuthController::class, 'verifyPasswordOtp'])
    ->middleware('throttle:10,1')->name('company.password.otp.verify');
Route::post('/pemulihan/perusahaan/otp/kirim-ulang', [CompanyAuthController::class, 'resendPasswordOtp'])
    ->middleware('throttle:3,1')->name('company.password.otp.resend');
Route::get('/pemulihan/perusahaan/kata-sandi-baru', [CompanyAuthController::class, 'showResetPassword'])
    ->name('company.password.reset');
Route::post('/pemulihan/perusahaan/kata-sandi-baru', [CompanyAuthController::class, 'updatePassword'])
    ->middleware('throttle:5,1')->name('company.password.update');
