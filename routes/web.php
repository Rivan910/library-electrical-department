<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/library', [DashboardController::class, 'index'])->name('library.index');
    Route::post('/library/sync', [DashboardController::class, 'sync'])->name('library.sync');
    // Document routes
    Route::get('/browse-by-rack', [App\Http\Controllers\DocumentController::class, 'browseByRack'])->name('documents.racks');
    Route::get('/reports', [App\Http\Controllers\DocumentController::class, 'reports'])->name('documents.reports');
    Route::get('/reports/export-pdf', [App\Http\Controllers\DocumentController::class, 'exportReportsPdf'])->name('documents.reports.exportPdf');
    Route::get('/reports/export-excel', [App\Http\Controllers\DocumentController::class, 'exportReportsExcel'])->name('documents.reports.exportExcel');
    Route::get('/documents/create', [App\Http\Controllers\DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents', [App\Http\Controllers\DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{document}/view', [App\Http\Controllers\DocumentController::class, 'viewFile'])->name('documents.view');
    Route::get('/documents/{document}/download', [App\Http\Controllers\DocumentController::class, 'downloadFile'])->name('documents.download');
    Route::get('/documents/{document}/edit', [App\Http\Controllers\DocumentController::class, 'edit'])->name('documents.edit');
    Route::match(['put', 'patch'], '/documents/{document}', [App\Http\Controllers\DocumentController::class, 'update'])->name('documents.update');
    Route::delete('/documents/{document}', [App\Http\Controllers\DocumentController::class, 'destroy'])->name('documents.destroy');
    Route::get('/users', [UserController::class, 'index'])
        ->middleware('role:admin')
        ->name('users.index');

    Route::get('/users/create', [UserController::class, 'create'])
        ->middleware('role:admin')
        ->name('users.create');

    Route::post('/users', [UserController::class, 'store'])
        ->middleware('role:admin')
        ->name('users.store');

    Route::get('/users/{user}/edit', [UserController::class, 'edit'])
        ->middleware('role:admin')
        ->name('users.edit');

    Route::put('/users/{user}', [UserController::class, 'update'])
        ->middleware('role:admin')
        ->name('users.update');

    Route::delete('/users/{user}', [UserController::class, 'destroy'])
        ->middleware('role:admin')
        ->name('users.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
