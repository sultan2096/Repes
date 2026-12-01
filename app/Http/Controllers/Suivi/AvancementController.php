<?php

namespace App\Http\Controllers\Suivi;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Avancement;
use App\Services\ProgressionService;
use Illuminate\Http\Request;

class AvancementController extends Controller
{
    public function store(Request $request, Activite $activite, ProgressionService $service)
    {
        abort_unless($request->user()->hasPermission('advancements.create'), 403);
        abort_unless($activite->owner_id === $request->user()->id || $request->user()->hasPermission('activities.update_all'), 403);
        $data = $request->validate(['rate' => ['required', 'numeric', 'between:0,100'], 'comment' => ['nullable', 'string']]);
        $service->submit($activite, $request->user(), (float) $data['rate'], $data['comment'] ?? null);

        return back()->with('status', 'Avancement soumis en validation.');
    }

    public function validate(Request $request, Avancement $avancement, ProgressionService $service)
    {
        abort_unless($request->user()->hasPermission('advancements.validate'), 403);
        $service->validate($avancement, $request->user());

        return back()->with('status', 'Avancement validé.');
    }

    public function reject(Request $request, Avancement $avancement, ProgressionService $service)
    {
        abort_unless($request->user()->hasPermission('advancements.validate'), 403);
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:3']]);
        $service->reject($avancement, $request->user(), $data['rejection_reason']);

        return back()->with('status', 'Avancement rejeté avec motif.');
    }
}
