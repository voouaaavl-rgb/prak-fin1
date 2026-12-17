<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Любой неизвестный адрес проходит через группу web: 404 в общем дизайне
Route::fallback(fn () => abort(404));
