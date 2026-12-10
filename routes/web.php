<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\PartnerController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/profile/partner/invitations', [PartnerController::class, 'storeInvitation'])->name('partner.invitations.store');
    Route::post('/invitations/{token}/accept', [PartnerController::class, 'acceptInvitation'])->name('invitations.accept');
    Route::post('/invitations/{token}/decline', [PartnerController::class, 'declineInvitation'])->name('invitations.decline');
    Route::post('/profile/partner/unlink', [PartnerController::class, 'unlink'])->name('partner.unlink');
    Route::get('/profile/partner', [PartnerController::class, 'index'])->name('partner.index');
    Route::get('/invitations/{token}', [PartnerController::class, 'show'])->name('invitations.show');
});
