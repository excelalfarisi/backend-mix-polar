<?php

use App\Http\Controllers\PortalLogoutController;
use Illuminate\Support\Facades\Route;

// One logout endpoint is shared by all four POLAR stakeholder roles.
Route::post('/logout', PortalLogoutController::class)->name('logout');
