<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/', 'home')->name('home');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');

    Route::get('/profile/partner', [PartnerController::class, 'index'])->name('partner.index');
    Route::post('/profile/partner/invitations', [PartnerController::class, 'storeInvitation'])->name('partner.invitations.store');
    Route::post('/profile/partner/invitations/{invitation}/accept', [PartnerController::class, 'acceptById'])->name('partner.invitations.accept');
    Route::post('/profile/partner/invitations/{invitation}/decline', [PartnerController::class, 'declineById'])->name('partner.invitations.decline');
    Route::post('/profile/partner/unlink', [PartnerController::class, 'unlink'])->name('partner.unlink');

    Route::get('/profile/taxonomies', [CategoryController::class, 'index'])->name('taxonomies.index');
    Route::post('/profile/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::patch('/profile/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/profile/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::post('/profile/tags', [TagController::class, 'store'])->name('tags.store');
    Route::patch('/profile/tags/{tag}', [TagController::class, 'update'])->name('tags.update');
    Route::delete('/profile/tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');

    Route::get('/invitations/{token}', [PartnerController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}/accept', [PartnerController::class, 'acceptInvitation'])->name('invitations.accept');
    Route::post('/invitations/{token}/decline', [PartnerController::class, 'declineInvitation'])->name('invitations.decline');
});
