<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiSetting;
use App\Services\Ai\CorpusExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiAdminController extends Controller
{
    public function index()
    {
        $stats = null;
        $health = null;
        try {
            $base = config('repes_ai.service_url');
            $headers = ['X-RepeS-AI-Key' => config('repes_ai.secret')];
            $health = Http::timeout(3)->get($base . '/health')->json();
            $stats = Http::timeout(3)->withHeaders($headers)->get($base . '/stats')->json();
        } catch (\Throwable) {
        }

        return view('admin.ai.index', [
            'settings' => [
                'enabled' => AiSetting::get('enabled', 'true'),
                'engine' => AiSetting::get('engine', 'extractive'),
                'rate_limit' => AiSetting::get('rate_limit', (string) config('repes_ai.rate_limit')),
            ],
            'health' => $health,
            'stats' => $stats,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'engine' => 'required|in:extractive,ollama,external',
            'rate_limit' => 'required|integer|min:1|max:120',
        ]);
        AiSetting::set('enabled', $request->boolean('enabled') ? 'true' : 'false');
        AiSetting::set('engine', $data['engine']);
        AiSetting::set('rate_limit', (string) $data['rate_limit']);
        return back()->with('status', __('repes.content.saved'));
    }

    public function reindex(CorpusExporter $exporter)
    {
        $result = $exporter->export();
        try {
            Http::timeout(30)
                ->withHeaders(['X-RepeS-AI-Key' => config('repes_ai.secret')])
                ->post(config('repes_ai.service_url') . '/reindex');
        } catch (\Throwable) {
            return back()->with('status', __('repes.ai_admin.reindex_exported_offline', ['count' => $result['chunks']]));
        }
        return back()->with('status', __('repes.ai_admin.reindex_done', ['count' => $result['chunks']]));
    }
}
