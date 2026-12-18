<?php

use App\Http\Controllers\CameraController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReadingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'dashboard'])->name('dashboard');
Route::get('/monitor', [PageController::class, 'monitor'])->name('monitor');
Route::get('/peta', [PageController::class, 'map'])->name('map');
Route::get('/riwayat', [PageController::class, 'history'])->name('history');
Route::get('/tentang', [PageController::class, 'about'])->name('about');

Route::resource('kamera', CameraController::class)
    ->parameters(['kamera' => 'camera'])
    ->except('show')
    ->names('cameras');

Route::post('/readings', [ReadingController::class, 'store'])->name('readings.store');
