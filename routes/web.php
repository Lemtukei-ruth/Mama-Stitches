<?php

use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('public.home');

Route::get('/our-story', [HomeController::class, 'ourStory'])->name('public.our-story');
Route::get('/about-us', [HomeController::class, 'ourStory'])->name('public.about-us');

Route::get('/our-artisans', [HomeController::class, 'ourArtisans'])->name('public.our-artisans');
Route::get('/our-impact', [HomeController::class, 'ourImpact'])->name('public.our-impact');
Route::get('/partnerships', [HomeController::class, 'partnerships'])->name('public.partnerships');

Route::get('/shop', [ShopController::class, 'index'])->name('public.shop.index');
Route::get('/products', [ShopController::class, 'index'])->name('public.products');
Route::get('/shop/{slug}', [ShopController::class, 'show'])->name('public.shop.show');

Route::get('/journal', [HomeController::class, 'journal'])->name('public.journal.index');
Route::get('/gallery-impact-stories', [HomeController::class, 'journal'])->name('public.gallery');
Route::get('/journal/{slug}', [HomeController::class, 'showPost'])->name('public.journal.show');

Route::get('/contact', [HomeController::class, 'contact'])->name('public.contact');
Route::post('/contact', [HomeController::class, 'submitContact'])
    ->middleware('throttle:10,1')
    ->name('public.contact.submit');

// Published CMS pages only (CMS-01: draft/review pages return 404).
Route::get('/pages/{slug}', [HomeController::class, 'showCmsPage'])->name('public.cms.page');
