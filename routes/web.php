<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OAuthController;
use Illuminate\Support\Facades\Auth;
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

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/dashboard', DashboardController::class)->middleware(['salla.introspect'])->name('dashboard');

Auth::routes();


// OAuth routes must be accessible to guests to perform the login
Route::get('/oauth/redirect', [OAuthController::class, 'redirect'])->name('oauth.redirect');
Route::get('/oauth/callback', [OAuthController::class, 'callback'])->name('oauth.callback');

// Dashboard AI enhancement routes (Protected)
Route::group(['middleware' => 'auth'], function () {
    Route::post('/enhance', [\App\Http\Controllers\EnhanceController::class, 'enhance'])->name('enhance.start');
    Route::get('/enhance/status/{jobId}', [\App\Http\Controllers\EnhanceController::class, 'status'])->name('enhance.status');
    Route::post('/enhance/apply', [\App\Http\Controllers\EnhanceController::class, 'apply'])->name('enhance.apply');
});
