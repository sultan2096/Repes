<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Meeting;
use App\Models\Programme;
use App\Models\Rapport;
use Illuminate\Http\Request;

class ParliamentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('parliament.index', [
            'programmes' => Programme::with('resultats.indicateurs')->get(),
            'documents' => Document::where('visibility', 'parliamentary')->where('status', 'published')->latest()->limit(20)->get(),
            'reports' => Rapport::latest()->limit(10)->get(),
            'meetings' => $user->hasPermission('meetings.read') ? Meeting::latest('starts_at')->limit(5)->get() : collect(),
        ]);
    }
}
