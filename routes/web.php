<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FinanceApiController;
use Illuminate\Support\Facades\Route;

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

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::prefix('api')->group(function () {
        Route::get('/health', [FinanceApiController::class, 'health']);
        Route::get('/dashboard', [FinanceApiController::class, 'dashboard']);

        Route::get('/transactions', [FinanceApiController::class, 'transactions']);
        Route::post('/transactions', [FinanceApiController::class, 'storeTransaction']);
        Route::get('/transactions/{id}', [FinanceApiController::class, 'showTransaction']);
        Route::put('/transactions/{id}', [FinanceApiController::class, 'updateTransaction']);
        Route::delete('/transactions/{id}', [FinanceApiController::class, 'deleteTransaction']);

        Route::get('/categories', [FinanceApiController::class, 'categories']);
        Route::post('/categories', [FinanceApiController::class, 'storeCategory']);
        Route::get('/categories/{id}', [FinanceApiController::class, 'showCategory']);
        Route::put('/categories/{id}', [FinanceApiController::class, 'updateCategory']);
        Route::delete('/categories/{id}', [FinanceApiController::class, 'deleteCategory']);

        Route::get('/savings', [FinanceApiController::class, 'savings']);
        Route::post('/savings', [FinanceApiController::class, 'storeSaving']);
        Route::get('/savings/{id}', [FinanceApiController::class, 'showSaving']);
        Route::put('/savings/{id}', [FinanceApiController::class, 'updateSaving']);
        Route::delete('/savings/{id}', [FinanceApiController::class, 'deleteSaving']);
    });
});
