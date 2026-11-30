<?php

namespace App\Http\Controllers;

use App\Models\Activite;
use App\Models\Expense;
use App\Services\BudgetService;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    public function index(BudgetService $service)
    {
        $rows = Activite::orderBy('title')->get()->map(fn ($a) => ['activity' => $a] + $service->summary($a));

        return view('budget.index', ['rows' => $rows, 'activities' => Activite::orderBy('title')->get(), 'expenses' => Expense::latest('spent_at')->limit(20)->get()]);
    }

    public function store(Request $request, BudgetService $service)
    {
        $data = $request->validate([
            'activite_id' => ['required', 'exists:activites,id'], 'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'], 'spent_at' => ['required', 'date'],
        ]);
        $service->recordExpense($request->user(), $data);

        return back()->with('status', 'Dépense enregistrée.');
    }
}
