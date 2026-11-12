<?php

// Infos système (groupe Surveillance) : lecture seule
use App\Http\Controllers\Pages\InfosSystemeController;
use Illuminate\Support\Facades\Route;

Route::get('/infos-systeme', [InfosSystemeController::class, 'index'])->name('infos-systeme');
