<?php

use App\Http\Controllers\Public\HomeController;
use Illuminate\Support\Facades\Route;

Route::domain(config('app.domain'))->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::post('/cotizar', [HomeController::class, 'storeInquiry'])
        ->middleware('throttle:contact-inquiries')
        ->name('public.inquiries.store');
});
