<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Suivi\ActiviteController;
use App\Http\Controllers\Suivi\AvancementController;
use App\Http\Controllers\Suivi\PtbaController;
use App\Http\Controllers\Suivi\ReportController;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    '2fa.configured',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard', ['dashboard' => app(DashboardService::class)->data()]);
    })->name('dashboard');

    Route::middleware('permission:ptba.read')->group(function () {
        Route::get('ptba', [PtbaController::class, 'index'])->name('ptba.index');
        Route::post('ptba', [PtbaController::class, 'store'])->name('ptba.store');
        Route::get('ptba/{ptba}', [PtbaController::class, 'show'])->name('ptba.show');
        Route::patch('ptba/{ptba}/validate', [PtbaController::class, 'validatePtba'])->name('ptba.validate');
        Route::post('ptba/{ptba}/change-requests', [PtbaController::class, 'requestChange'])->name('ptba.change-requests.store');
        Route::patch('ptba-change-requests/{change}/review', [PtbaController::class, 'reviewChange'])->name('ptba.change-requests.review');
    });

    Route::resource('activites', ActiviteController::class)->middleware('permission:activities.read');
    Route::post('activites/{activite}/avancements', [AvancementController::class, 'store'])->name('avancements.store');
    Route::patch('avancements/{avancement}/validate', [AvancementController::class, 'validate'])->name('avancements.validate');
    Route::patch('avancements/{avancement}/reject', [AvancementController::class, 'reject'])->name('avancements.reject');

    Route::middleware('permission:reports.read')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}/download/{format}', [ReportController::class, 'download'])->name('reports.download');
    });
    Route::post('programmes/{programme}/reports/generate', [ReportController::class, 'generate'])
        ->name('reports.generate')
        ->middleware('permission:reports.generate');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)
            ->except(['show'])
            ->middleware('permission:users.manage');
        Route::patch('users/{user}/reset-2fa', [UserController::class, 'resetTwoFactor'])
            ->name('users.reset-2fa')
            ->middleware('permission:users.manage');
        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index')
            ->middleware('permission:audit.view');
    });
});
