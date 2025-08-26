<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});




Route::get('/run-artisan-migrate', function () {
    if (request('key') !== 'waytogolf20250103') {
        abort(403);
    }
    // 更新 migrations
    $output = Artisan::call('migrate');
    return Artisan::output();
});
