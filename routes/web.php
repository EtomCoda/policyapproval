<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
/* 
Route::get('/', function () {
    return ['Laravel' => app()->version()];
}); */


Route::get('/', function () {
    return view('welcome');
});

Route::get('/hello', function () {
    return response('<h1>Hello world</h1>', 200)
    ->header('Content-Type', 'text/html')
    ->header('foo','bar');
});

/* Route::fallback(function() {
    return response()->json(['Status' => '200 Ok']);
}); */

// Redirect to Laravel 404 error page
Route::get('/error-404', function () {
    abort(404);
});

Route::fallback(function() {
    //return view('welcome');
    abort(404);
});


require __DIR__.'/auth.php';
