<?php

use App\Http\Controllers\Frontend\OfficeController as Office;
use App\Http\Controllers\Backend\AdminController as Admin;
use App\Http\Middleware\Staff;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'frontend.login')->name('login');
    Route::post('/login', [Office::class, 'login'])->middleware('throttle:8,1');
});
Route::post('/logout', [Office::class, 'logout'])->middleware('auth');

Route::middleware(['auth', Staff::class])->group(function () {
    Route::get('/', [Office::class, 'index'])->name('dashboard');
    foreach (['attendance', 'tasks', 'reports', 'messages', 'account'] as $page) {
        Route::get('/' . $page, [Office::class, 'index'])->name($page);
    }
    Route::post('/account', [Office::class, 'password'])->middleware('throttle:6,1');
    Route::post('/tasks', [Office::class, 'task']);
    Route::get('/tasks/{id}/attachment', [Office::class, 'taskAttachment'])->whereNumber('id');
    Route::post('/messages', [Office::class, 'message']);
    Route::post('/reports', [Office::class, 'report']);
    Route::get('/reports/{id}', [Office::class, 'download'])->whereNumber('id');

    Route::prefix('backend')->name('backend.')->middleware(Staff::class . ':admin')->group(function () {
        Route::get('/', [Admin::class, 'dashboard'])->name('dashboard');
        Route::get('/employees', [Admin::class, 'employees'])->name('employees');
        Route::post('/employees', [Admin::class, 'staff']);
        Route::post('/attendance', [Admin::class, 'mark']);
        Route::get('/tasks', [Admin::class, 'tasks'])->name('tasks');
        Route::post('/tasks', [Admin::class, 'task']);
        Route::get('/tasks/export', [Admin::class, 'exportTasks'])->name('tasks.export');
        Route::get('/attendance-report', [Admin::class, 'report'])->name('report');
        Route::get('/attendance-report/export', [Admin::class, 'exportRange'])->name('report.export');
        Route::get('/export', [Admin::class, 'export'])->name('export');
        Route::post('/settings', [Admin::class, 'settings']);
        Route::get('/messages', [Admin::class, 'messages'])->name('messages');
        Route::post('/messages/{id}', [Admin::class, 'review']);
    });
});
