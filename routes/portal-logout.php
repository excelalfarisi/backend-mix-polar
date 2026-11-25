<?php

use App\Http\Controllers\PortalLogoutController;
use Illuminate\Support\Facades\Route;

Route::post('/logout', PortalLogoutController::class)->name('logout');
