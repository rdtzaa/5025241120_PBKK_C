<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SiteController;


// Route::inertia('/', 'Welcome')->name('home');
Route::get('/halo', function()
{
    return "Halo, bro";
});

Route::get('/halo-juga', [SiteController::class, 'haloJuga']);

