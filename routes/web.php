<?php

use Illuminate\Support\Facades\Route;
use QuerySpy\Http\Controllers\DashboardController;

Route::get('/', [DashboardController::class, 'index']);
Route::get('/entries/{id}', [DashboardController::class, 'show'])->whereNumber('id')->name('queryspy.entries.show');
