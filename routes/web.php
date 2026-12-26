<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Backend\ServiceController;
use App\Http\Controllers\Backend\AdminLoginController;
use App\Http\Controllers\Backend\RoomTypeController;
use App\Http\Controllers\Backend\RoomController;

// Laravel Authentication Routes for Regular Users (login, register, logout, password reset)
Auth::routes();

// Default dashboard route after login (if not overridden by role redirect)
Route::get('/home', [HomeController::class, 'index'])->name('home');

// Category listing route
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');

// Public Frontend Page Routes (accessible to everyone)
Route::get('/', [PageController::class, 'index'])->name('pages.home');
Route::get('/services', [PageController::class, 'services'])->name('pages.services');

// Separate Login / Logout Routes for Admin & Property Owner
Route::get('/backend/login', [AdminLoginController::class, 'showLoginForm'])->name('backend.login');
Route::post('/backend/login', [AdminLoginController::class, 'login'])->name('backend.login.submit');
Route::post('/backend/logout', [AdminLoginController::class, 'logout'])->name('backend.logout');

// Backend Management Routes (restricted to logged-in Admin and Property Owner roles)
Route::middleware(['auth', 'role:admin,owner'])->group(function () {
    // CRUD routes for Services (index, create, store, show, edit, update, destroy)
    Route::resource('/backend/services', ServiceController::class);
});

Route::middleware(['auth', 'role:admin,owner'])->group(function () {
    Route::resource('/backend/services', ServiceController::class);
    Route::resource('/backend/room-types', RoomTypeController::class);
    Route::resource('/backend/rooms', RoomController::class);
});

// Example: Admin-only routes (uncomment when you add user or system management)
// Route::middleware(['auth', 'role:admin'])->group(function () {
//     // Route::resource('/backend/users', UserController::class);
// });
