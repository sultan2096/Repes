<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Proxy sécurisé vers le service REPES AI (Python/FastAPI).
 * Le service n'est jamais exposé directement : tout passe par ici,
 * avec limitation de débit par IP et secret serveur-à-serveur.
 */
class RepeAiController extends Controller
{
    public function status()
    {
        if (! config('repes_ai.enabled')) {
            return response()->json(['available' => false]);
        }
        try {
            $r = Http::timeout(3)->get(config('repes_ai.service_url') . '/health');
            return response()->json(['available' => $r->ok()]);
        } catch (\Throwable) {
            return response()->json(['available' => false]);
        }
    }

    public function chat(Request $request)
    {
        if (! config('repes_ai.enabled')) {
            return response()->json(['error' => 'disabled'], 503);
        }
        $data = $request->validate([
            'question' => 'required|string|min:2|max:1000',
            'lang' => 'nullable|in:fr,en',
        ]);

        // Défense basique contre l'injection de prompts : on borne et on nettoie
        $question = trim(preg_replace('/\s+/', ' ', $data['question']));

        try {
            $r = Http::timeout(config('repes_ai.timeout'))
                ->withHeaders(['X-RepeS-AI-Key' => config('repes_ai.secret')])
                ->post(config('repes_ai.service_url') . '/chat', [
                    'question' => $question,
                    'lang' => $data['lang'] ?? app()->getLocale(),
                ]);
            if ($r->failed()) {
                return response()->json(['error' => 'unavailable'], 502);
            }
            return response()->json($r->json());
        } catch (\Throwable) {
            return response()->json(['error' => 'unavailable'], 502);
        }
    }

    public function transcribe(Request $request)
    {
        if (! config('repes_ai.enabled')) {
            return response()->json(['error' => 'disabled'], 503);
        }
        $request->validate(['audio' => 'required|file|max:10240|mimes:webm,ogg,wav,mp3,m4a']);
        try {
            $r = Http::timeout(30)
                ->withHeaders(['X-RepeS-AI-Key' => config('repes_ai.secret')])
                ->attach('file', file_get_contents($request->file('audio')->getRealPath()), 'audio.webm')
                ->post(config('repes_ai.service_url') . '/stt');
            return response()->json($r->json(), $r->status());
        } catch (\Throwable) {
            return response()->json(['error' => 'unavailable'], 502);
        }
    }
}
