<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PastHistoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RestaurantArchiveController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\RestaurantPreferenceController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\VisitItemController;
use App\Http\Controllers\VisitPhotoController;
use App\Http\Controllers\VisitTagController;
use Illuminate\Support\Facades\Route;

Route::get('/health/db', [HealthCheckController::class, 'database'])->name('health.db');

Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:6,1')
    ->name('verification.verify');

Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware('guest')->group(function () {
    Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [RestaurantController::class, 'toVisit'])->name('home');
    Route::get('/visited', [RestaurantController::class, 'visited'])->name('restaurants.visited');
    Route::get('/favorites', [RestaurantController::class, 'favorites'])->name('restaurants.favorites');

    Route::resource('restaurants', RestaurantController::class)->except(['index']);
    Route::post('/restaurants/{restaurant}/archive', [RestaurantArchiveController::class, 'archive'])->name('restaurants.archive');
    Route::post('/restaurants/{restaurant}/restore', [RestaurantArchiveController::class, 'restore'])->name('restaurants.restore');
    Route::put('/restaurants/{restaurant}/preference', [RestaurantPreferenceController::class, 'update'])->name('restaurants.preference.update');

    Route::post('/restaurants/{restaurant}/visits', [VisitController::class, 'store'])->name('restaurants.visits.store');
    Route::get('/visits/{visit}', [VisitController::class, 'show'])->name('visits.show');
    Route::patch('/visits/{visit}', [VisitController::class, 'update'])->name('visits.update');
    Route::delete('/visits/{visit}', [VisitController::class, 'destroy'])->name('visits.destroy');

    Route::post('/visits/{visit}/items', [VisitItemController::class, 'store'])->name('visits.items.store');
    Route::patch('/visits/{visit}/items/{item}', [VisitItemController::class, 'update'])->name('visits.items.update');
    Route::delete('/visits/{visit}/items/{item}', [VisitItemController::class, 'destroy'])->name('visits.items.destroy');
    Route::post('/visits/{visit}/photos', [VisitPhotoController::class, 'store'])->name('visits.photos.store');
    Route::delete('/visits/{visit}/photos/{photo}', [VisitPhotoController::class, 'destroy'])->name('visits.photos.destroy');
    Route::put('/visits/{visit}/tags', [VisitTagController::class, 'sync'])->name('visits.tags.sync');
    Route::put('/visits/{visit}/review', [ReviewController::class, 'save'])->name('visits.review.save');
    Route::post('/visits/{visit}/review/complete', [ReviewController::class, 'complete'])->name('visits.review.complete');

    Route::get('/media/{disk}/{path}', [MediaController::class, 'show'])
        ->where('path', '.*')
        ->middleware('signed')
        ->name('media.signed');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
    Route::get('/profile/archived', [RestaurantArchiveController::class, 'index'])->name('restaurants.archived');
    Route::get('/profile/history', [PastHistoryController::class, 'index'])->name('profile.history.index');
    Route::get('/profile/history/{visit}', [PastHistoryController::class, 'show'])->name('profile.history.show');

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
