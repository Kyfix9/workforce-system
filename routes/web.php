<?php

use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\SiteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employee\LeaveController;
use App\Http\Controllers\Employee\ScheduleController;
use App\Http\Controllers\Manager\AssignmentController;
use App\Http\Controllers\Manager\LeaveReviewController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    // Shared by every role
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Employee / Technician
    Route::middleware('role:employee')->prefix('my')->name('employee.')->group(function () {
        Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');
        Route::get('/leave/request', [LeaveController::class, 'create'])->name('leave.create');
        Route::post('/leave', [LeaveController::class, 'store'])->name('leave.store');
        Route::get('/schedule', ScheduleController::class)->name('schedule');
    });

    // Operations Manager
    Route::middleware('role:manager')->prefix('manager')->name('manager.')->group(function () {
        Route::get('/leave', [LeaveReviewController::class, 'index'])->name('leave.index');
        Route::post('/leave/{leave}/approve', [LeaveReviewController::class, 'approve'])->name('leave.approve');
        Route::post('/leave/{leave}/reject', [LeaveReviewController::class, 'reject'])->name('leave.reject');

        Route::get('/schedule', [AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('/schedule/new', [AssignmentController::class, 'create'])->name('assignments.create');
        Route::post('/schedule', [AssignmentController::class, 'store'])->name('assignments.store');
        Route::get('/schedule/{assignment}/reschedule', [AssignmentController::class, 'edit'])->name('assignments.edit');
        Route::put('/schedule/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::get('/needs-review', [AssignmentController::class, 'review'])->name('review.index');
    });

    // System Administrator
    Route::middleware('role:administrator')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('employees', EmployeeController::class)->except(['show', 'destroy']);
        Route::resource('sites', SiteController::class)->except(['show', 'destroy']);
    });

    // Reports: managers and administrators
    Route::middleware('role:manager,administrator')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/leave', [ReportController::class, 'leave'])->name('leave');
        Route::get('/schedule', [ReportController::class, 'schedule'])->name('schedule');
    });
});

require __DIR__.'/auth.php';
