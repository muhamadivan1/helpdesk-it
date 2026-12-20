<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\SlaPolicyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TicketActionController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    // Tiket
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/comments', [TicketActionController::class, 'comment'])->name('tickets.comment');
    Route::patch('/tickets/{ticket}/status', [TicketActionController::class, 'status'])->name('tickets.status');
    Route::patch('/tickets/{ticket}/assignee', [TicketActionController::class, 'assign'])->name('tickets.assign');
    Route::patch('/tickets/{ticket}/priority', [TicketActionController::class, 'priority'])->name('tickets.priority');
    Route::post('/tickets/{ticket}/rating', [TicketActionController::class, 'rate'])->name('tickets.rate');
    Route::get('/attachments/{attachment}', [TicketActionController::class, 'attachment'])->name('attachments.show');

    // Basis pengetahuan (baca: semua; tulis: teknisi & admin)
    Route::get('/kb', [ArticleController::class, 'index'])->name('kb.index');
    Route::middleware('role:agent,admin')->group(function () {
        Route::get('/kb/create', [ArticleController::class, 'create'])->name('kb.create');
        Route::post('/kb', [ArticleController::class, 'store'])->name('kb.store');
        Route::get('/kb/{article}/edit', [ArticleController::class, 'edit'])->name('kb.edit');
        Route::put('/kb/{article}', [ArticleController::class, 'update'])->name('kb.update');
        Route::delete('/kb/{article}', [ArticleController::class, 'destroy'])->name('kb.destroy');
    });
    Route::get('/kb/{article}', [ArticleController::class, 'show'])->name('kb.show');

    // Notifikasi & profil
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Khusus Admin IT
    Route::middleware('role:admin')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::prefix('admin')->name('admin.')->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
            Route::get('/sla', [SlaPolicyController::class, 'index'])->name('sla.index');
            Route::put('/sla', [SlaPolicyController::class, 'update'])->name('sla.update');
        });
    });
});
