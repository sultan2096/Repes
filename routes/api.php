<?php

use App\Http\Controllers\Api\ApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [ApiController::class, 'issueToken']);

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::get('/dashboard', [ApiController::class, 'dashboard']);

    Route::middleware('permission:programme.read')->group(function () {
        Route::get('/programmes', [ApiController::class, 'programmes']);
        Route::get('/programmes/{programme}', [ApiController::class, 'programme']);
    });

    Route::get('/ptba', [ApiController::class, 'ptbas'])->middleware('permission:ptba.read');
    Route::get('/ptba/{ptba}', [ApiController::class, 'ptba'])->middleware('permission:ptba.read');
    Route::post('/ptba', [ApiController::class, 'storePtba'])->middleware('permission:ptba.manage');

    Route::get('/activites', [ApiController::class, 'activites'])->middleware('permission:activities.read');
    Route::get('/activites/{activite}', [ApiController::class, 'activite'])->middleware('permission:activities.read');
    Route::post('/activites', [ApiController::class, 'storeActivite'])->middleware('permission:activities.create');
    Route::patch('/activites/{activite}', [ApiController::class, 'updateActivite'])->middleware('permission:activities.read');
    Route::delete('/activites/{activite}', [ApiController::class, 'destroyActivite'])->middleware('permission:activities.update_all');

    Route::post('/activites/{activite}/avancements', [ApiController::class, 'storeAvancement'])->middleware('permission:advancements.create');
    Route::patch('/avancements/{avancement}/validate', [ApiController::class, 'validateAvancement'])->middleware('permission:advancements.validate');
    Route::patch('/avancements/{avancement}/reject', [ApiController::class, 'rejectAvancement'])->middleware('permission:advancements.validate');

    Route::get('/indicateurs', [ApiController::class, 'indicateurs'])->middleware('permission:indicators.read');
    Route::patch('/indicateurs/{indicateur}', [ApiController::class, 'updateIndicateur'])->middleware('permission:indicators.manage');

    Route::get('/rapports', [ApiController::class, 'rapports'])->middleware('permission:reports.read');
    Route::post('/programmes/{programme}/rapports', [ApiController::class, 'generateRapport'])->middleware('permission:reports.generate');

    Route::get('/documents', [ApiController::class, 'documents'])->middleware('permission:documents.read');
});
