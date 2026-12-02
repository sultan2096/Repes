<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Ai\AiController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ParliamentController;
use App\Http\Controllers\Ged\DocumentController;
use App\Http\Controllers\ImportExport\ImportExportController;
use App\Http\Controllers\Portal\PublicPortalController;
use App\Http\Controllers\Portal\RepeAiController;
use App\Http\Controllers\Admin\AiAdminController;
use App\Http\Controllers\Ged\MeetingController;
use App\Http\Controllers\Partenaire\ContributionController;
use App\Http\Controllers\Suivi\ActiviteController;
use App\Http\Controllers\Surveillance\SurveillanceReportController;
use App\Http\Controllers\Suivi\AvancementController;
use App\Http\Controllers\Suivi\PtbaController;
use App\Http\Controllers\Suivi\ReportController;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Route;

Route::middleware('feature:portal.public')->get('/', [PublicPortalController::class, 'index'])->name('portal.index');
Route::middleware('feature:portal.public')->group(function () {
    Route::get('actualites', [PublicPortalController::class, 'posts'])->name('portal.posts');
    Route::get('actualites/{post:slug}', [PublicPortalController::class, 'post'])->name('portal.post');
    Route::get('agenda', [PublicPortalController::class, 'agenda'])->name('portal.agenda');
    Route::get('galerie', [PublicPortalController::class, 'gallery'])->name('portal.gallery');
    Route::get('publications', [PublicPortalController::class, 'publications'])->name('portal.publications');
    Route::get('partenaires', [PublicPortalController::class, 'partners'])->name('portal.partners');
    Route::get('contact', [PublicPortalController::class, 'contact'])->name('portal.contact');
    Route::post('contact', [PublicPortalController::class, 'sendContact'])->name('portal.contact.send');

Route::middleware(['throttle:60,1'])->group(function () {
    Route::get('repes-ai/status', [RepeAiController::class, 'status'])->name('ai.status');
});
Route::post('repes-ai/chat', [RepeAiController::class, 'chat'])->middleware('throttle:10,1')->name('ai.chat');
Route::post('repes-ai/transcribe', [RepeAiController::class, 'transcribe'])->middleware('throttle:20,1')->name('ai.transcribe');
    Route::get('recherche', [PublicPortalController::class, 'search'])->name('portal.search');
    Route::get('pages/{slug}', [PublicPortalController::class, 'page'])->name('portal.page');
    Route::get('publications/{document}/telecharger', [PublicPortalController::class, 'downloadPublication'])->name('portal.publications.download');
    Route::get('rapports/{report}/telecharger/{format}', [PublicPortalController::class, 'downloadReport'])->name('portal.reports.download');
});

Route::get('lang/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['fr', 'en'], true), 404);
    session(['locale' => $locale]);
    return back();
})->name('locale.switch');


Route::middleware('feature:surveillance')->group(function () {
    Route::get('surveillance/signaler', [SurveillanceReportController::class, 'create'])->name('surveillance.create');
    Route::post('surveillance/signalements', [SurveillanceReportController::class, 'store'])->name('surveillance.store');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    '2fa.configured',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard', [
            'dashboard' => app(DashboardService::class)->data(user: request()->user()),
            'roleView' => app(DashboardService::class)->roleView(request()->user()),
            'roleData' => app(DashboardService::class)->dataForRole(request()->user()),
        ]);
    })->name('dashboard');

    Route::middleware('permission:ptba.read')->group(function () {
        Route::get('ptba', [PtbaController::class, 'index'])->name('ptba.index');
        Route::get('ptba/{ptba}', [PtbaController::class, 'show'])->name('ptba.show');
        Route::post('ptba/{ptba}/change-requests', [PtbaController::class, 'requestChange'])->name('ptba.change-requests.store');
    });
    Route::post('ptba', [PtbaController::class, 'store'])->name('ptba.store')->middleware('permission:ptba.manage');
    Route::patch('ptba/{ptba}/validate', [PtbaController::class, 'validatePtba'])->name('ptba.validate')->middleware('permission:ptba.validate');
    Route::patch('ptba-change-requests/{change}/review', [PtbaController::class, 'reviewChange'])->name('ptba.change-requests.review')->middleware('permission:ptba.validate');

    Route::resource('activites', ActiviteController::class)->middleware('permission:activities.read');
    Route::post('activites/{activite}/avancements', [AvancementController::class, 'store'])->name('avancements.store')->middleware('permission:advancements.create');
    Route::patch('avancements/{avancement}/validate', [AvancementController::class, 'validate'])->name('avancements.validate');
    Route::patch('avancements/{avancement}/reject', [AvancementController::class, 'reject'])->name('avancements.reject');
    Route::get('avancements/{avancement}/attachments/{attachment}', [AvancementController::class, 'downloadAttachment'])->name('avancements.attachments.download');

    Route::resource('indicateurs', \App\Http\Controllers\Suivi\IndicateurController::class)
        ->except(['show'])
        ->parameters(['indicateurs' => 'indicateur'])
        ->middleware('permission:indicators.read');

    Route::middleware('permission:reports.read')->group(function () {
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{report}/download/{format}', [ReportController::class, 'download'])->name('reports.download');
    });
    Route::post('programmes/{programme}/reports/generate', [ReportController::class, 'generate'])
        ->name('reports.generate')
        ->middleware('permission:reports.generate');


    Route::middleware('permission:documents.read')->group(function () {
        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    });
    Route::middleware('permission:documents.deposit')->group(function () {
        Route::get('documents/create', [DocumentController::class, 'create'])->name('documents.create');
        Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::post('documents/{document}/versions', [DocumentController::class, 'newVersion'])->name('documents.versions.store');
        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');
    });

    Route::middleware('permission:meetings.read')->group(function () {
        Route::get('meetings', [MeetingController::class, 'index'])->name('meetings.index');
        Route::get('meetings/{meeting}', [MeetingController::class, 'show'])->whereNumber('meeting')->name('meetings.show');
    });
    Route::middleware('permission:meetings.manage')->group(function () {
        Route::get('meetings/create', [MeetingController::class, 'create'])->name('meetings.create');
        Route::post('meetings', [MeetingController::class, 'store'])->name('meetings.store');
        Route::post('meetings/{meeting}/minutes', [MeetingController::class, 'saveMinutes'])->name('meetings.minutes.save');
        Route::patch('meeting-actions/{action}/complete', [MeetingController::class, 'completeAction'])->name('meeting-actions.complete')->withoutMiddleware('permission:meetings.manage');
        Route::patch('minutes/{minute}/approve', [MeetingController::class, 'approveMinutes'])->name('minutes.approve');
        Route::post('meetings/{meeting}/actions', [MeetingController::class, 'storeAction'])->name('meetings.actions.store');
    });

    // Contributions des partenaires : depot, suivi et examen par la coordination.
    Route::middleware('permission:contributions.submit|contributions.review')->group(function () {
        Route::get('contributions', [ContributionController::class, 'index'])->name('contributions.index');
        Route::get('contributions/create', [ContributionController::class, 'create'])->name('contributions.create')->middleware('permission:contributions.submit');
        Route::post('contributions', [ContributionController::class, 'store'])->name('contributions.store')->middleware('permission:contributions.submit');
        Route::get('contributions/{contribution}', [ContributionController::class, 'show'])->whereNumber('contribution')->name('contributions.show');
        Route::get('contributions/{contribution}/attachment', [ContributionController::class, 'downloadAttachment'])->whereNumber('contribution')->name('contributions.attachment');
        Route::post('contributions/{contribution}/review', [ContributionController::class, 'review'])->whereNumber('contribution')->name('contributions.review')->middleware('permission:contributions.review');
    });


    Route::middleware('permission:ai.use')->group(function () {
        Route::get('ai', [AiController::class, 'index'])->name('ai.index');
        Route::post('ai', [AiController::class, 'store'])->name('ai.store');
    });
    Route::patch('ai/{aiRequest}/validate', [AiController::class, 'validateProposal'])->name('ai.validate')->middleware('permission:ai.validate');
    Route::patch('ai/{aiRequest}/reject', [AiController::class, 'reject'])->name('ai.reject')->middleware('permission:ai.validate');


    Route::middleware(['feature:surveillance', 'permission:surveillance.validate'])->group(function () {
        Route::get('surveillance/signalements', [SurveillanceReportController::class, 'index'])->name('surveillance.index');
        Route::patch('surveillance/signalements/{report}/validate', [SurveillanceReportController::class, 'validateReport'])->name('surveillance.validate');
        Route::patch('surveillance/signalements/{report}/reject', [SurveillanceReportController::class, 'reject'])->name('surveillance.reject');
    });


    Route::middleware('permission:exports.manage')->get('import-export/activities/export', [ImportExportController::class, 'exportActivities'])->name('import-export.activities.export');
    Route::middleware('permission:imports.manage')->group(function () {
        Route::get('import-export', [ImportExportController::class, 'index'])->name('import-export.index');
        Route::post('import-export/activities', [ImportExportController::class, 'importActivities'])->name('import-export.activities.import');
        Route::post('import-export/indicateurs', [ImportExportController::class, 'importIndicateurs'])->name('import-export.indicateurs.import');
        Route::post('import-export/parlementaires', [ImportExportController::class, 'importParlementaires'])->name('import-export.parlementaires.import');
    });

    Route::middleware('permission:partners.read')->get('partenaires-interne', [App\Http\Controllers\PartnerController::class, 'index'])->name('partners.index');
    Route::middleware('permission:partners.manage')->group(function () {
        Route::post('partenaires-interne', [App\Http\Controllers\PartnerController::class, 'store'])->name('partners.store');
        Route::patch('partenaires-interne/{partner}', [App\Http\Controllers\PartnerController::class, 'update'])->name('partners.update');
        Route::post('partenaires-interne/{partner}/contacts', [App\Http\Controllers\PartnerController::class, 'storeContact'])->name('partners.contacts.store');
        Route::delete('contacts-partenaires/{contact}', [App\Http\Controllers\PartnerController::class, 'destroyContact'])->name('partners.contacts.destroy');
    });

    Route::middleware(['feature:parliamentary.space', 'permission:parliamentary.access'])->get('parlement', [ParliamentController::class, 'index'])->name('parliament.index');

    Route::middleware(['feature:budget', 'permission:budget.read'])->group(function () {
        Route::get('budget', [BudgetController::class, 'index'])->name('budget.index');
        Route::get('budget/expenses/{expense}/receipt', [BudgetController::class, 'downloadReceipt'])->name('budget.expenses.receipt');
    });
    Route::middleware(['feature:budget', 'permission:budget.manage'])->group(function () {
        Route::post('budget/expenses', [BudgetController::class, 'store'])->name('budget.expenses.store');
        Route::patch('budget/expenses/{expense}/validate', [BudgetController::class, 'validate'])->name('budget.expenses.validate');
        Route::patch('budget/expenses/{expense}/cancel', [BudgetController::class, 'cancel'])->name('budget.expenses.cancel');
    });
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::delete('user/other-browser-sessions', [ProfileController::class, 'destroySessions'])->name('profile.sessions.destroy');
    Route::delete('user/account', [ProfileController::class, 'destroyAccount'])->name('profile.account.destroy');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)
            ->except(['show'])
            ->middleware('permission:users.manage');
        Route::patch('users/{user}/reset-2fa', [UserController::class, 'resetTwoFactor'])
            ->name('users.reset-2fa')
            ->middleware('permission:users.manage');
        Route::delete('users/{user}/force', [UserController::class, 'forceDestroy'])
            ->name('users.force-destroy')
            ->middleware('permission:users.manage');
        Route::middleware('permission:content.manage')->group(function () {
            Route::get('contenus', [ContentController::class, 'index'])->name('content.index');
            Route::post('contenus/posts', [ContentController::class, 'storePost'])->name('content.posts.store');
            Route::patch('contenus/posts/{post}', [ContentController::class, 'updatePost'])->name('content.posts.update');
            Route::patch('contenus/pages/{page}', [ContentController::class, 'updatePage'])->name('content.pages.update');
            Route::patch('contenus/principes/{principle}', [ContentController::class, 'updatePrinciple'])->name('content.principles.update');
            Route::post('contenus/events', [ContentController::class, 'storeEvent'])->name('content.events.store');
            Route::patch('contenus/events/{event}', [ContentController::class, 'updateEvent'])->name('content.events.update');
            Route::delete('contenus/events/{event}', [ContentController::class, 'destroyEvent'])->name('content.events.destroy');
            Route::get('contenus/posts/{post}/preview', [ContentController::class, 'previewPost'])->name('content.posts.preview');
            Route::post('contenus/gallery', [ContentController::class, 'storeGalleryItem'])->name('content.gallery.store');
            Route::patch('contenus/gallery/{item}', [ContentController::class, 'updateGalleryItem'])->name('content.gallery.update');
            Route::delete('contenus/gallery/{item}', [ContentController::class, 'destroyGalleryItem'])->name('content.gallery.destroy');
            Route::post('contenus/hero', [ContentController::class, 'storeHeroSlide'])->name('content.hero.store');
            Route::patch('contenus/hero/{slide}', [ContentController::class, 'updateHeroSlide'])->name('content.hero.update');
            Route::delete('contenus/hero/{slide}', [ContentController::class, 'destroyHeroSlide'])->name('content.hero.destroy');
            Route::post('contenus/reseaux-sociaux', [ContentController::class, 'storeSocialLink'])->name('content.social.store');
            Route::patch('contenus/reseaux-sociaux/{link}', [ContentController::class, 'updateSocialLink'])->name('content.social.update');
            Route::delete('contenus/reseaux-sociaux/{link}', [ContentController::class, 'destroySocialLink'])->name('content.social.destroy');
            Route::get('repes-ai', [AiAdminController::class, 'index'])->name('ai.index');
            Route::patch('repes-ai', [AiAdminController::class, 'update'])->name('ai.update');
            Route::post('repes-ai/reindex', [AiAdminController::class, 'reindex'])->name('ai.reindex');
            Route::patch('contenus/messages/{message}/read', [ContentController::class, 'markMessageRead'])->name('content.messages.read');
        });
        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->name('audit-logs.index')
            ->middleware('permission:audit.view');
        Route::get('parametres', [\App\Http\Controllers\Admin\SystemController::class, 'settings'])
            ->name('settings.index')
            ->middleware('permission:system.settings');
        Route::middleware('permission:backups.manage')->group(function () {
            Route::get('sauvegardes', [\App\Http\Controllers\Admin\SystemController::class, 'backups'])->name('backups.index');
            Route::post('sauvegardes', [\App\Http\Controllers\Admin\SystemController::class, 'storeBackup'])->name('backups.store');
            Route::get('sauvegardes/{name}/telecharger', [\App\Http\Controllers\Admin\SystemController::class, 'downloadBackup'])->name('backups.download');
            Route::delete('sauvegardes/{name}', [\App\Http\Controllers\Admin\SystemController::class, 'destroyBackup'])->name('backups.destroy');
        });
    });
});
