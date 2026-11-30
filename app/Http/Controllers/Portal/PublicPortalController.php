<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Programme;
use App\Models\Rapport;

class PublicPortalController extends Controller
{
    public function index()
    {
        return view('portal.index', [
            'programmes'=>Programme::with('resultats.indicateurs')->get(),
            'documents'=>Document::where('visibility','public')->where('status','published')->latest()->limit(12)->get(),
            'reports'=>Rapport::latest()->limit(8)->get(),
        ]);
    }
}
