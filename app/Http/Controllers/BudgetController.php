<?php

namespace App\Http\Controllers;

use App\Models\Activite;
use App\Models\Expense;
use App\Services\BudgetService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BudgetController extends Controller
{
    public function index(BudgetService $service)
    {
        $rows = Activite::orderBy('title')->get()->map(fn ($a) => ['activity' => $a] + $service->summary($a));

        return view('budget.index', [
            'rows' => $rows,
            'activities' => Activite::orderBy('title')->get(),
            'expenses' => Expense::with(['activite', 'creator', 'validator'])->latest('spent_at')->limit(50)->get(),
            'pendingCount' => $service->pendingCount(),
            'canManage' => request()->user()->hasPermission('budget.manage'),
        ]);
    }

    public function store(Request $request, BudgetService $service)
    {
        $data = $request->validate([
            'activite_id' => ['required', 'exists:activites,id'],
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'spent_at' => ['required', 'date'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $service->recordExpense($request->user(), $data, $request->file('receipt'));

        return back()->with('status', __('repes.ui.expense_recorded'));
    }

    public function validate(Request $request, Expense $expense, BudgetService $service)
    {
        abort_unless($request->user()->hasPermission('budget.manage'), 403);
        try {
            $service->validate($expense, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['expense' => $e->getMessage()]);
        }

        return back()->with('status', __('repes.ui.expense_validated'));
    }

    public function cancel(Request $request, Expense $expense, BudgetService $service)
    {
        abort_unless($request->user()->hasPermission('budget.manage'), 403);
        $data = $request->validate(['cancel_reason' => ['required', 'string', 'min:3', 'max:500']]);
        try {
            $service->cancel($expense, $request->user(), $data['cancel_reason']);
        } catch (DomainException $e) {
            return back()->withErrors(['expense' => $e->getMessage()]);
        }

        return back()->with('status', __('repes.ui.expense_cancelled'));
    }

    public function downloadReceipt(Request $request, Expense $expense): StreamedResponse
    {
        abort_unless($request->user()->hasPermission('budget.read'), 403);
        abort_unless($expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path), 404);

        return Storage::disk('local')->download($expense->receipt_path);
    }
}
