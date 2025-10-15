<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CobrancaController;
use App\Http\Controllers\DashboardController;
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

// Rotas públicas
Route::get('/', function () {
    return redirect('/login');
});

// Rotas de autenticação
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Rotas protegidas por autenticação
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Cobranças
    Route::resource('cobrancas', CobrancaController::class);
    Route::get('/cobrancas/{cobranca}/status', [CobrancaController::class, 'status'])->name('cobrancas.status');
    Route::get('/cobrancas/{cobranca}/qr-code', [CobrancaController::class, 'qrCode'])->name('cobrancas.qr-code');

    // API Routes (para AJAX)
    Route::prefix('api')->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('api.me');
        Route::get('/cobrancas', [CobrancaController::class, 'list'])->name('api.cobrancas.list');
    });
});
