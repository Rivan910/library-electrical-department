<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingController;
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
    // Document routes (read-only for all authenticated users)
    Route::get('/browse-by-rack', [App\Http\Controllers\DocumentController::class, 'browseByRack'])->name('documents.racks');
    Route::get('/documents/{document}/view', [App\Http\Controllers\DocumentController::class, 'viewFile'])->name('documents.view');
    Route::get('/documents/{document}/download', [App\Http\Controllers\DocumentController::class, 'downloadFile'])->name('documents.download');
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
    Route::get('/avatar/{user}', [SettingController::class, 'showAvatar'])->name('avatar.show');

    // Admin-only Document Management & Settings routes
    Route::middleware(['role:admin'])->group(function () {
        Route::post('/library/sync', [DashboardController::class, 'sync'])->name('library.sync');
        Route::get('/documents/create', [App\Http\Controllers\DocumentController::class, 'create'])->name('documents.create');
        Route::post('/documents', [App\Http\Controllers\DocumentController::class, 'store'])->name('documents.store');
        Route::post('/documents/{document}/pdf', [App\Http\Controllers\DocumentController::class, 'uploadPdf'])->name('documents.pdf.upload');
        Route::delete('/documents/{document}/pdf', [App\Http\Controllers\DocumentController::class, 'deletePdf'])->name('documents.pdf.delete');
        Route::get('/documents/{document}/edit', [App\Http\Controllers\DocumentController::class, 'edit'])->name('documents.edit');
        Route::match(['put', 'patch'], '/documents/{document}', [App\Http\Controllers\DocumentController::class, 'update'])->name('documents.update');
        Route::delete('/documents/{document}', [App\Http\Controllers\DocumentController::class, 'destroy'])->name('documents.destroy');

        Route::get('/reports', [App\Http\Controllers\DocumentController::class, 'reports'])->name('documents.reports');
        Route::get('/reports/export-pdf', [App\Http\Controllers\DocumentController::class, 'exportReportsPdf'])->name('documents.reports.exportPdf');
        Route::get('/reports/export-excel', [App\Http\Controllers\DocumentController::class, 'exportReportsExcel'])->name('documents.reports.exportExcel');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings/profile', [SettingController::class, 'updateProfile'])->name('settings.profile');
        Route::delete('/settings/profile/avatar', [SettingController::class, 'destroyAvatar'])->name('settings.profile.avatar.destroy');
        Route::put('/settings/password', [SettingController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->name('settings.password');
        Route::post('/settings/racks', [SettingController::class, 'storeRack'])->name('settings.racks.store');
        Route::put('/settings/racks', [SettingController::class, 'saveRacks'])->name('settings.racks.save');
        Route::match(['put', 'patch'], '/settings/racks/{id}', [SettingController::class, 'updateRack'])->name('settings.racks.update');
        Route::delete('/settings/racks/{id}', [SettingController::class, 'destroyRack'])->name('settings.racks.destroy');
        Route::post('/settings/users', [SettingController::class, 'storeUser'])->name('settings.users.store');
        Route::put('/settings/users', [SettingController::class, 'saveUsers'])->name('settings.users.save');
        Route::put('/settings/users/{user}', [SettingController::class, 'updateUser'])->name('settings.users.update');
        Route::delete('/settings/users/{user}', [SettingController::class, 'destroyUser'])->name('settings.users.destroy');
        Route::post('/settings/sync', [SettingController::class, 'syncNow'])->name('settings.sync');
        Route::post('/settings/cache-clear', [SettingController::class, 'clearCache'])->name('settings.cache-clear');
    });
});

require __DIR__ . '/auth.php';
