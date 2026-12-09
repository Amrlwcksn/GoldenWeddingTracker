<?php

use App\Http\Controllers\Client\DashboardController;
use App\Http\Controllers\Client\DocumentController;
use App\Http\Controllers\Client\EventController;
use App\Http\Controllers\Client\PaymentController;
use App\Http\Controllers\Client\ProfileController;
use App\Http\Controllers\Client\ProgressController;
use App\Http\Controllers\Client\ProjectController;
use App\Http\Controllers\Client\ReportController;
use App\Http\Controllers\Client\StateController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:client'])
    ->prefix('client')
    ->name('client.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

        Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

        Route::get('/projects/{project}/assignments/{assignment}/progress', [ProgressController::class, 'index'])
            ->name('projects.assignments.progress');
        Route::get('/projects/{project}/assignments/{assignment}/documents', [DocumentController::class, 'index'])
            ->name('projects.assignments.documents');
        Route::get('/media/{media}/download', [ProgressController::class, 'downloadMedia'])
            ->name('progress.media.download');
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])
            ->middleware('signed')
            ->name('documents.download');

        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])
            ->middleware('throttle:20,1')
            ->name('reports.export');

        Route::get('/state', StateController::class)
            ->middleware('throttle:60,1')
            ->name('state');
        Route::get('/events', EventController::class)
            ->middleware('throttle:60,1')
            ->name('events');
    });
