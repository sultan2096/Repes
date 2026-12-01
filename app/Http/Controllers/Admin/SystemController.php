<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackupService;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Supervision de la plateforme reservee au super administrateur :
 * etat des services, fonctionnalites actives et sauvegardes.
 */
class SystemController extends Controller
{
    public function settings(Request $request)
    {
        abort_unless($request->user()->hasPermission('system.settings'), 403);

        return view('admin.settings', [
            'health' => $this->health(),
            'features' => $this->features(),
        ]);
    }

    public function backups(Request $request, BackupService $service)
    {
        abort_unless($request->user()->hasPermission('backups.manage'), 403);

        return view('admin.backups', ['backups' => $service->list()]);
    }

    public function storeBackup(Request $request, BackupService $service)
    {
        abort_unless($request->user()->hasPermission('backups.manage'), 403);
        $result = $service->generate();
        AuditLogger::record('backup.created', null, ['file' => $result['file'], 'rows' => $result['rows']]);

        return back()->with('status', __('repes.backups.created', ['rows' => $result['rows'], 'tables' => $result['tables']]));
    }

    public function downloadBackup(Request $request, string $name, BackupService $service)
    {
        abort_unless($request->user()->hasPermission('backups.manage'), 403);
        $path = $service->path($name);
        abort_unless($path, 404);

        return response()->download($path, $name);
    }

    public function destroyBackup(Request $request, string $name, BackupService $service)
    {
        abort_unless($request->user()->hasPermission('backups.manage'), 403);
        abort_unless($service->delete($name), 404);
        AuditLogger::record('backup.deleted', null, ['file' => $name]);

        return back()->with('status', __('repes.backups.deleted'));
    }

    private function health(): array
    {
        $db = ['ok' => false, 'detail' => ''];
        try {
            DB::select('SELECT 1');
            $db = ['ok' => true, 'detail' => DB::connection()->getDriverName().' — '.DB::connection()->getDatabaseName()];
        } catch (\Throwable $e) {
            $db['detail'] = __('repes.settings.db_error');
        }

        $ai = ['ok' => false, 'detail' => ''];
        try {
            $response = Http::timeout(3)->get(rtrim(config('repes_ai.service_url'), '/').'/health');
            $ai = ['ok' => $response->ok(), 'detail' => $response->ok() ? __('repes.settings.ai_online') : __('repes.settings.ai_error')];
        } catch (\Throwable $e) {
            $ai['detail'] = __('repes.settings.ai_unreachable');
        }

        return [
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'env' => config('app.env'),
            'debug' => config('app.debug') ? __('repes.settings.debug_on') : __('repes.settings.debug_off'),
            'debug_ok' => ! config('app.debug'),
            'db' => $db,
            'ai' => $ai,
            'cache' => config('cache.default'),
            'session' => config('session.driver'),
            'queue' => config('queue.default'),
            'locale' => app()->getLocale(),
        ];
    }

    private function features(): array
    {
        $flags = ['portal.public', 'budget', 'parliamentary.space', 'meetings', 'ai.assistant', 'bilingual', 'import_export.advanced', 'security.enhanced', 'surveillance'];
        $out = [];
        foreach ($flags as $flag) {
            $out[$flag] = \App\Support\Repes::enabled($flag);
        }

        return $out;
    }
}
