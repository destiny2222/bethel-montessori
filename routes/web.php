<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

if (file_exists(__DIR__.'/auth.php')) {
    require __DIR__.'/auth.php';
}

if (file_exists(__DIR__.'/admin.php')) {
    require __DIR__.'/admin.php';
}
