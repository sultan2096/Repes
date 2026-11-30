<?php

namespace App\Http\Controllers;

use App\Models\Partner;
use App\Models\PartnerContact;
use App\Support\AuditLogger;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    public function index()
    {
        return view('partners.index', ['partners' => Partner::with('contacts')->orderBy('organization')->orderBy('name')->paginate(20)]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasPermission('partners.manage'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'organization' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
        ]);
        $partner = Partner::create($data + ['active' => true]);
        AuditLogger::record('partner.created', $partner, [], $request->user()->id);
        return back()->with('status', __('repes.partners.saved'));
    }

    public function update(Request $request, Partner $partner)
    {
        abort_unless($request->user()->hasPermission('partners.manage'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'organization' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'active' => 'boolean',
        ]);
        $partner->update($data + ['active' => $request->boolean('active')]);
        AuditLogger::record('partner.updated', $partner, [], $request->user()->id);
        return back()->with('status', __('repes.partners.saved'));
    }

    public function storeContact(Request $request, Partner $partner)
    {
        abort_unless($request->user()->hasPermission('partners.manage'), 403);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'function' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
        ]);
        $contact = $partner->contacts()->create($data);
        AuditLogger::record('partner_contact.created', $contact, [], $request->user()->id);
        return back()->with('status', __('repes.partners.saved'));
    }

    public function destroyContact(Request $request, PartnerContact $contact)
    {
        abort_unless($request->user()->hasPermission('partners.manage'), 403);
        AuditLogger::record('partner_contact.deleted', $contact, [], $request->user()->id);
        $contact->delete();
        return back()->with('status', __('repes.partners.saved'));
    }
}
