<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StopController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// 1. Durakları Listele (GET)
Route::get('/stops', [StopController::class, 'index']);

// 2. Yeni Durak Ekle (POST) -> İşte bu satır eksikse iğne ekleyemezsin!
Route::post('/stops', [StopController::class, 'store']);

// 3. Durak Sil (DELETE)
Route::delete('/stops/{id}', [StopController::class, 'destroy']);

// 4. Rota Hesapla (GET)
Route::get('/route', [StopController::class, 'findRoute']);
