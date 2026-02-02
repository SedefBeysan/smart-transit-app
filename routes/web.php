<?php

use Illuminate\Support\Facades\Route;

// Ana sayfaya (http://127.0.0.1:8000) girince 'map' isimli dosyayı göster.
Route::get('/', function () {
    return view('map');
});