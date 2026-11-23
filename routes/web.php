<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'landing'])->name('landing');
Route::get('/docs', [PageController::class, 'docs'])->name('docs');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy', [PageController::class, 'privacy'])->name('privacy');

// not signed in
// every page with a form carries a token tied to the session: a browser must never show an old copy of it
Route::middleware(['guest.only', 'no.store'])->group(function () {
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/forgot-password', [AuthController::class, 'forgotForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->middleware('throttle:10,1');
    Route::get('/reset-password', [AuthController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:10,1');
});
// the link in the e-mail works whether or not the visitor is signed in
Route::get('/verify-email', [AuthController::class, 'verify'])->name('verification.verify')->middleware(['throttle:20,1', 'no.store']);

Route::middleware(['signed.in', 'no.store'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/resend-verification', [AuthController::class, 'resend'])->name('verification.resend')->middleware('throttle:10,1');

    Route::get('/app', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/app/projects/new', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/app/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/app/projects/{id}', [ProjectController::class, 'show'])->name('projects.show');
    Route::patch('/app/projects/{id}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/app/projects/{id}/rotate-secret', [ProjectController::class, 'rotate'])->name('projects.rotate');
    Route::put('/app/projects/{id}/push', [ProjectController::class, 'setPush'])->name('projects.push.set');
    Route::delete('/app/projects/{id}/push', [ProjectController::class, 'removePush'])->name('projects.push.remove');
    Route::post('/app/projects/{id}/disable', [ProjectController::class, 'disable'])->name('projects.disable');

    Route::get('/app/account', [AccountController::class, 'show'])->name('account');
    Route::patch('/app/account', [AccountController::class, 'update'])->name('account.update');
    Route::put('/app/account/password', [AccountController::class, 'password'])->name('account.password');

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('admin');
        Route::post('/accounts/{id}/disable', [AdminController::class, 'disableAccount'])->name('admin.accounts.disable');
        Route::post('/projects/{id}/disable', [AdminController::class, 'disableProject'])->name('admin.projects.disable');
    });
});
