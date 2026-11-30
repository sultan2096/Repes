<?php

namespace App\Http\Controllers\Ged;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\User;
use App\Notifications\RepesAlertNotification;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $documents = Document::query()
            ->when(! $user->hasPermission('documents.internal'), fn ($q) => $q->where('visibility', '!=', 'internal'))
            ->when(! $user->hasPermission('documents.parliamentary'), fn ($q) => $q->where('visibility', '!=', 'parliamentary'))
            ->when($request->filled('q'), function ($q) use ($request) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $request->q).'%';
                $q->where(fn ($s) => $s->where('title', 'like', $like)->orWhere('category', 'like', $like)->orWhere('original_name', 'like', $like));
            })
            ->latest()->paginate(20)->withQueryString();
        return view('documents.index', compact('documents'));
    }

    public function create() { return view('documents.form', ['document' => new Document]); }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $file = $request->file('file');
        $path = $file->store('documents');
        $document = Document::create($data + [
            'file_path' => $path, 'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(), 'uploaded_by' => $request->user()->id, 'status' => 'published',
        ]);
        $document->versions()->create(['version'=>1,'file_path'=>$path,'original_name'=>$file->getClientOriginalName(),'created_by'=>$request->user()->id]);
        AuditLogger::record('document.deposited', $document, ['visibility'=>$document->visibility], $request->user()->id);
        return redirect()->route('documents.index')->with('status', 'Document déposé.');
    }

    public function download(Request $request, Document $document)
    {
        abort_unless($document->canBeReadBy($request->user()), 403);
        AuditLogger::record('document.downloaded', $document, [], $request->user()->id);
        return Storage::download($document->file_path, $document->original_name);
    }

    public function newVersion(Request $request, Document $document)
    {
        abort_unless($request->user()->hasPermission('documents.manage') || $document->uploaded_by === $request->user()->id, 403);
        $request->validate(['file' => ['required','file','max:20480']]);
        $file = $request->file('file');
        $version = $document->current_version + 1;
        $path = $file->store('documents');
        $document->versions()->create(['version'=>$version,'file_path'=>$path,'original_name'=>$file->getClientOriginalName(),'created_by'=>$request->user()->id]);
        $document->update(['file_path'=>$path,'original_name'=>$file->getClientOriginalName(),'mime_type'=>$file->getMimeType(),'size'=>$file->getSize(),'current_version'=>$version]);
        AuditLogger::record('document.version_added', $document, ['version'=>$version], $request->user()->id);
        return back()->with('status', 'Version '.$version.' ajoutée.');
    }

    public function destroy(Request $request, Document $document)
    {
        abort_unless($request->user()->hasPermission('documents.manage'), 403);
        $document->delete();
        AuditLogger::record('document.soft_deleted', $document, [], $request->user()->id);
        return back()->with('status', 'Document placé en corbeille.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'title'=>['required','string','max:255'], 'category'=>['nullable','string','max:100'],
            'visibility'=>['required',Rule::in(['public','internal','parliamentary'])],
            'file'=>['required','file','max:20480','mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,txt'],
        ]);
    }
}
