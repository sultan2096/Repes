<?php

namespace App\Http\Controllers\Suivi;

use App\Http\Controllers\Controller;
use App\Models\Activite;
use App\Models\Avancement;
use App\Models\AvancementAttachment;
use App\Services\ProgressionService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvancementController extends Controller
{
    public function store(Request $request, Activite $activite, ProgressionService $service)
    {
        abort_unless($request->user()->hasPermission('advancements.create'), 403);
        abort_unless($activite->owner_id === $request->user()->id || $request->user()->hasPermission('activities.update_all'), 403);

        $data = $request->validate([
            'rate' => ['required', 'numeric', 'between:0,100'],
            'comment' => ['nullable', 'string'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ]);

        try {
            $avancement = $service->submit($activite, $request->user(), (float) $data['rate'], $data['comment'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['rate' => $e->getMessage()]);
        }

        foreach ($request->file('attachments', []) as $file) {
            $path = $file->store('avancements/'.$avancement->id, 'local');
            $avancement->attachments()->create([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
            ]);
        }

        return back()->with('status', 'Avancement soumis en validation.');
    }

    public function validate(Request $request, Avancement $avancement, ProgressionService $service)
    {
        abort_unless($request->user()->hasPermission('advancements.validate'), 403);
        try {
            $service->validate($avancement, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['avancement' => $e->getMessage()]);
        }

        return back()->with('status', 'Avancement validé.');
    }

    public function reject(Request $request, Avancement $avancement, ProgressionService $service)
    {
        abort_unless($request->user()->hasPermission('advancements.validate'), 403);
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'min:3']]);
        try {
            $service->reject($avancement, $request->user(), $data['rejection_reason']);
        } catch (DomainException $e) {
            return back()->withErrors(['avancement' => $e->getMessage()]);
        }

        return back()->with('status', 'Avancement rejeté avec motif.');
    }

    public function downloadAttachment(Request $request, Avancement $avancement, AvancementAttachment $attachment): StreamedResponse
    {
        $user = $request->user();
        $allowed = $user->hasPermission('advancements.validate')
            || $user->hasPermission('activities.update_all')
            || $avancement->author_id === $user->id
            || $avancement->activite?->owner_id === $user->id;
        abort_unless($allowed && $attachment->avancement_id === $avancement->id, 403);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
