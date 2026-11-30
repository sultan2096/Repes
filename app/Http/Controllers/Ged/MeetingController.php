<?php

namespace App\Http\Controllers\Ged;

use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\MeetingAction;
use App\Models\Minute;
use App\Models\Partner;
use App\Models\User;
use App\Notifications\RepesAlertNotification;
use App\Support\AuditLogger;
use Illuminate\Http\Request;

class MeetingController extends Controller
{
    public function index()
    {
        return view('meetings.index', ['meetings'=>Meeting::with('minutes')->latest('starts_at')->paginate(20)]);
    }

    public function create()
    {
        return view('meetings.form', ['meeting'=>new Meeting, 'users'=>User::where('active',true)->orderBy('name')->get(), 'partners'=>Partner::where('active',true)->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $meeting = Meeting::create($data + ['organizer_id'=>$request->user()->id]);
        foreach (($data['participants'] ?? []) as $participant) {
            [$type,$id] = explode(':', $participant);
            $meeting->participants()->create($type === 'user' ? ['user_id'=>$id] : ['partner_id'=>$id]);
        }
        AuditLogger::record('meeting.created', $meeting);

        foreach ($meeting->participants()->whereNotNull('user_id')->with('user')->get() as $participant) {
            if ($participant->user && $participant->user->id !== $request->user()->id) {
                $participant->user->notify(new RepesAlertNotification(
                    'meeting_invitation',
                    'Convocation : '.$meeting->title.' — '.$meeting->starts_at->format('d/m/Y H:i'),
                    route('meetings.show', $meeting)
                ));
            }
        }
        return redirect()->route('meetings.show', $meeting)->with('status','Réunion créée.');
    }

    public function show(Meeting $meeting)
    {
        $meeting->load(['participants.user','participants.partner','minutes','actions.owner']);
        return view('meetings.show', ['meeting' => $meeting, 'users' => User::where('active', true)->orderBy('name')->get()]);
    }

    public function saveMinutes(Request $request, Meeting $meeting)
    {
        abort_unless($request->user()->hasPermission('meetings.manage'), 403);
        $data = $request->validate(['content'=>['required','string','min:20']]);
        $minutes = $meeting->minutes;
        if ($minutes?->status === 'approved') abort(422, 'Compte rendu approuvé figé.');
        if ($minutes) {
            $minutes->update($data);
        } else {
            $minutes = $meeting->minutes()->create($data + ['created_by'=>$request->user()->id, 'status'=>'draft']);
        }
        AuditLogger::record('minutes.saved', $minutes);
        return back()->with('status','Compte rendu enregistré en brouillon.');
    }

    public function approveMinutes(Request $request, Minute $minute)
    {
        abort_unless($request->user()->hasPermission('meetings.manage'), 403);
        $minute->update(['status'=>'approved','approved_by'=>$request->user()->id,'approved_at'=>now()]);
        AuditLogger::record('minutes.approved', $minute);
        return back()->with('status','Compte rendu approuvé et figé.');
    }


    public function storeAction(Request $request, Meeting $meeting)
    {
        abort_unless($request->user()->hasPermission('meetings.manage'), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'owner_id' => ['nullable', 'exists:users,id'],
            'due_date' => ['required', 'date'],
        ]);
        $action = $meeting->actions()->create($data + ['status' => MeetingAction::STATUS_OPEN]);
        AuditLogger::record('meeting_action.created', $action);
        return back()->with('status', 'Action enregistrée.');
    }

    public function completeAction(Request $request, MeetingAction $action)
    {
        abort_unless(
            $request->user()->hasPermission('meetings.manage') || $request->user()->id === $action->owner_id,
            403
        );
        abort_if($action->status === MeetingAction::STATUS_DONE, 422, 'Action déjà clôturée.');
        $action->update(['status' => MeetingAction::STATUS_DONE, 'completed_at' => now()]);
        AuditLogger::record('meeting_action.completed', $action);
        return back()->with('status', 'Action clôturée.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'title'=>['required','string','max:255'], 'type'=>['required','string','max:50'], 'starts_at'=>['required','date'],
            'location'=>['nullable','string','max:255'], 'agenda'=>['nullable','string'], 'participants'=>['nullable','array'],
        ]);
    }
}
