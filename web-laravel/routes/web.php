<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\RankingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/change-password', [AuthController::class, 'showChangePasswordForm'])->name('password.change.form');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->name('password.change.submit');

    Route::get('/jobs', [JobController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/create', [JobController::class, 'create'])->name('jobs.create');
    Route::post('/jobs', [JobController::class, 'store'])->name('jobs.store');
    Route::get('/jobs/{id}', [JobController::class, 'show'])->name('jobs.show');
    Route::get('/jobs/{id}/edit', [JobController::class, 'edit'])->name('jobs.edit');
    Route::put('/jobs/{id}', [JobController::class, 'update'])->name('jobs.update');
    Route::delete('/jobs/{id}', [JobController::class, 'destroy'])->name('jobs.destroy');

    Route::get('/jobs/{jobId}/rankings', [RankingController::class, 'index'])->name('jobs.rankings');
    Route::post('/jobs/{jobId}/rankings/save-statuses', [RankingController::class, 'bulkUpdateReviewStatus'])->name('jobs.rankings.save-statuses');
    Route::post('/jobs/{jobId}/rankings/mark-emailed', [RankingController::class, 'markEmailSent'])->name('jobs.rankings.mark-emailed');
    Route::post('/applications/{id}/review-status', [RankingController::class, 'updateReviewStatus'])->name('applications.review-status');

    Route::post('/jobs/{jobId}/applications/upload', [ApplicationController::class, 'upload'])->name('applications.upload');
    Route::post('/jobs/{jobId}/applications/analyze-pending', [ApplicationController::class, 'analyzePendingByJob'])->name('applications.analyze-pending');
    Route::get('/jobs/{jobId}/applications/statuses', [ApplicationController::class, 'statusesByJob'])->name('applications.statuses');
    Route::post('/jobs/{jobId}/applications/queue-pending', [ApplicationController::class, 'queuePendingByJob'])->name('applications.queue-pending');
    Route::get('/jobs/{jobId}/applications/status', [ApplicationController::class, 'statusByJob'])->name('applications.status-by-job');
    Route::delete('/jobs/{jobId}/applications/bulk-delete', [ApplicationController::class, 'bulkDestroy'])->name('applications.bulk-delete');
    Route::get('/applications/{id}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::get('/applications/{id}/preview', [ApplicationController::class, 'preview'])->name('applications.preview');
    Route::post('/applications/{id}/analyze', [ApplicationController::class, 'analyze'])->name('applications.analyze');
    Route::delete('/applications/{id}', [ApplicationController::class, 'destroy'])->name('applications.destroy');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users');
    Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
    Route::post('/admin/users/{id}/toggle', [AdminUserController::class, 'toggleStatus'])->name('admin.users.toggle');
    Route::post('/admin/users/{id}/reset-password', [AdminUserController::class, 'resetPassword'])->name('admin.users.reset-password');
});
