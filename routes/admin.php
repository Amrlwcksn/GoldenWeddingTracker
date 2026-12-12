<?php

use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ProgressController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\VendorCategoryController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\VendorServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])
            ->middleware('throttle:20,1')
            ->name('reports.export');

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('/settings/logo', [SettingsController::class, 'updateLogo'])
            ->middleware('uploads')
            ->name('settings.logo.update');
        Route::delete('/settings/logo', [SettingsController::class, 'destroyLogo'])->name('settings.logo.destroy');
        Route::post('/settings/bank-accounts', [SettingsController::class, 'storeBankAccount'])->name('settings.bank-accounts.store');
        Route::put('/settings/bank-accounts/{bankAccount}', [SettingsController::class, 'updateBankAccount'])->name('settings.bank-accounts.update');
        Route::delete('/settings/bank-accounts/{bankAccount}', [SettingsController::class, 'destroyBankAccount'])->name('settings.bank-accounts.destroy');
        Route::delete('/settings/reset-data', [SettingsController::class, 'reset'])->name('settings.reset');

        Route::middleware('can:manage-backups')
            ->prefix('backups')
            ->name('backups.')
            ->group(function () {
                Route::get('/', [BackupController::class, 'index'])->name('index');
                Route::post('/', [BackupController::class, 'store'])
                    ->middleware('throttle:2,1')
                    ->name('store');
                Route::post('/upload', [BackupController::class, 'upload'])
                    ->middleware(['uploads', 'throttle:2,1'])
                    ->name('upload');
                Route::post('/restore', [BackupController::class, 'restore'])
                    ->middleware('throttle:2,1')
                    ->name('restore');

                Route::get('/incoming/{token}/restore', [BackupController::class, 'uploadPreview'])
                    ->where('token', '[A-Za-z0-9]+')
                    ->name('upload.preview');
                Route::delete('/incoming/{token}', [BackupController::class, 'destroyIncoming'])
                    ->where('token', '[A-Za-z0-9]+')
                    ->name('incoming.destroy');

                Route::get('/{file}/download', [BackupController::class, 'download'])
                    ->where('file', '[A-Za-z0-9._-]+')
                    ->name('download');
                Route::post('/{file}/verify', [BackupController::class, 'verify'])
                    ->where('file', '[A-Za-z0-9._-]+')
                    ->name('verify');
                Route::get('/{file}/restore', [BackupController::class, 'restorePreview'])
                    ->where('file', '[A-Za-z0-9._-]+')
                    ->name('restore.preview');
                Route::delete('/{file}', [BackupController::class, 'destroy'])
                    ->where('file', '[A-Za-z0-9._-]+')
                    ->name('destroy');
            });

        Route::patch('/clients/{client}/restore', [ClientController::class, 'restore'])
            ->name('clients.restore')
            ->withTrashed();

        Route::patch('/projects/{project}/restore', [ProjectController::class, 'restore'])
            ->name('projects.restore')
            ->withTrashed();

        Route::patch('/projects/{project}/status', [ProjectController::class, 'changeStatus'])
            ->name('projects.status');

        Route::get('/projects/{project}/assignments/{assignment}/kelola', [AssignmentController::class, 'manage'])
            ->name('projects.assignments.manage');

        Route::patch('/projects/{project}/assignments/{assignment}/restore', [AssignmentController::class, 'restore'])
            ->name('projects.assignments.restore')
            ->withTrashed();

        Route::patch('/projects/{project}/assignments/{assignment}/status', [AssignmentController::class, 'status'])
            ->name('projects.assignments.status');

        Route::get('/projects/{project}/assignments/{assignment}/progress', [ProgressController::class, 'index'])
            ->name('projects.assignments.progress.index');
        Route::get('/projects/{project}/assignments/{assignment}/progress/create', [ProgressController::class, 'create'])
            ->name('projects.assignments.progress.create');
        Route::post('/projects/{project}/assignments/{assignment}/progress', [ProgressController::class, 'store'])
            ->middleware('uploads')
            ->name('projects.assignments.progress.store');
        Route::get('/projects/{project}/assignments/{assignment}/progress/{update}/edit', [ProgressController::class, 'edit'])
            ->name('projects.assignments.progress.edit');
        Route::put('/projects/{project}/assignments/{assignment}/progress/{update}', [ProgressController::class, 'update'])
            ->middleware('uploads')
            ->name('projects.assignments.progress.update');
        Route::delete('/projects/{project}/assignments/{assignment}/progress/{update}', [ProgressController::class, 'destroy'])
            ->name('projects.assignments.progress.destroy');
        Route::get(
            '/projects/{project}/assignments/{assignment}/progress/{update}/media/{media}/download',
            [ProgressController::class, 'downloadMedia']
        )->name('projects.assignments.progress.media.download');

        Route::get('/projects/{project}/assignments/{assignment}/documents', [DocumentController::class, 'index'])
            ->name('projects.assignments.documents.index');
        Route::get('/projects/{project}/assignments/{assignment}/documents/create', [DocumentController::class, 'create'])
            ->name('projects.assignments.documents.create');
        Route::post('/projects/{project}/assignments/{assignment}/documents', [DocumentController::class, 'store'])
            ->middleware('uploads')
            ->name('projects.assignments.documents.store');
        Route::get('/projects/{project}/assignments/{assignment}/documents/{document}/edit', [DocumentController::class, 'edit'])
            ->name('projects.assignments.documents.edit');
        Route::put('/projects/{project}/assignments/{assignment}/documents/{document}', [DocumentController::class, 'update'])
            ->middleware('uploads')
            ->name('projects.assignments.documents.update');
        Route::delete('/projects/{project}/assignments/{assignment}/documents/{document}', [DocumentController::class, 'destroy'])
            ->name('projects.assignments.documents.destroy');
        Route::patch('/projects/{project}/assignments/{assignment}/documents/{document}/restore', [DocumentController::class, 'restore'])
            ->name('projects.assignments.documents.restore')
            ->withTrashed();
        Route::get(
            '/projects/{project}/assignments/{assignment}/documents/{document}/download',
            [DocumentController::class, 'download']
        )->middleware('signed')->name('projects.assignments.documents.download');

        Route::get('/projects/{project}/assignments/{assignment}/payments', [PaymentController::class, 'index'])
            ->name('projects.assignments.payments.index');
        Route::get('/projects/{project}/assignments/{assignment}/payments/create', [PaymentController::class, 'create'])
            ->name('projects.assignments.payments.create');
        Route::post('/projects/{project}/assignments/{assignment}/payments', [PaymentController::class, 'store'])
            ->name('projects.assignments.payments.store');
        Route::get('/projects/{project}/assignments/{assignment}/payments/{payment}/edit', [PaymentController::class, 'edit'])
            ->name('projects.assignments.payments.edit');
        Route::put('/projects/{project}/assignments/{assignment}/payments/{payment}', [PaymentController::class, 'update'])
            ->name('projects.assignments.payments.update');
        Route::patch('/projects/{project}/assignments/{assignment}/payments/{payment}/realization', [PaymentController::class, 'updateRealization'])
            ->name('projects.assignments.payments.realization');
        Route::delete('/projects/{project}/assignments/{assignment}/payments/{payment}', [PaymentController::class, 'destroy'])
            ->name('projects.assignments.payments.destroy');

        Route::resource('projects.assignments', AssignmentController::class)
            ->except(['index', 'show'])
            ->parameters(['assignments' => 'assignment']);

        // Katalog harus sebelum resource agar tidak tertangkap sebagai {vendor} = "catalog".
        Route::get('/vendors/catalog', [VendorController::class, 'catalog'])
            ->name('vendors.catalog');

        Route::patch('/vendors/{vendor}/restore', [VendorController::class, 'restore'])
            ->name('vendors.restore')
            ->withTrashed();

        Route::patch('/vendors/{vendor}/status', [VendorController::class, 'status'])
            ->name('vendors.status');

        Route::patch('/vendors/{vendor}/services/{service}/restore', [VendorServiceController::class, 'restore'])
            ->name('vendors.services.restore')
            ->withTrashed();

        Route::patch('/vendors/{vendor}/services/{service}/status', [VendorServiceController::class, 'status'])
            ->name('vendors.services.status');

        Route::resource('vendors.services', VendorServiceController::class)->except(['show']);
        Route::resource('vendors', VendorController::class);
        Route::resource('vendor-categories', VendorCategoryController::class)
            ->parameters(['vendor-categories' => 'category']);

        Route::resource('clients', ClientController::class);
        Route::resource('projects', ProjectController::class);
    });
