<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Models\AiRequest;
use App\Services\Ai\AiService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiController extends Controller
{
    public function index()
    {
        return view('ai.index', ['requests'=>AiRequest::with('user')->latest()->paginate(20)]);
    }

    public function store(Request $request, AiService $service)
    {
        $data = $request->validate(['feature'=>['required',Rule::in(['summary','assistant','report','translation'])], 'prompt'=>['required','string','min:5']]);
        $service->propose($request->user(), $data['feature'], $data['prompt']);
        return back()->with('status','Proposition IA générée. Validation humaine requise.');
    }

    public function validateProposal(AiRequest $aiRequest, AiService $service)
    {
        $service->validateProposal($aiRequest, request()->user());
        return back()->with('status','Proposition IA validée.');
    }

    public function reject(AiRequest $aiRequest, AiService $service)
    {
        $service->rejectProposal($aiRequest, request()->user());
        return back()->with('status','Proposition IA rejetée.');
    }
}
