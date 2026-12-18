<?php

namespace App\Http\Controllers;

use App\Models\ClerkBalancing;
use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public const CATEGORIES = [
        'Ingredients / Groceries', 'Utilities', 'Salaries & Wages', 'Rent',
        'Maintenance & Repairs', 'Transport', 'Packaging', 'Marketing', 'Other',
    ];

    /** GET /expenses */
    public function index(Request $request)
    {
        $from = $request->filled('from') ? $request->date('from') : now()->startOfMonth();
        $to   = $request->filled('to') ? $request->date('to') : now();

        $query = Expense::with('user')
            ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category));

        $total      = (clone $query)->sum('amount');
        $byCategory = (clone $query)->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderByDesc('total')->get();
        $expenses   = $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(25)->withQueryString();

        $modules    = auth()->user()->role->modules()->get();
        $categories = self::CATEGORIES;
        $hasOpenShift = ClerkBalancing::where('user_id', auth()->id())->where('status', 'open')->exists();

        return view('modules.expenses.index', compact(
            'expenses', 'total', 'byCategory', 'from', 'to', 'modules', 'categories', 'hasOpenShift'
        ));
    }

    /** POST /expenses */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'expense_date'   => 'required|date',
            'category'       => 'required|string|max:100',
            'description'    => 'nullable|string|max:255',
            'amount'         => 'required|numeric|min:0.01|max:99999999',
            'payment_method' => 'required|in:cash,card,bank_transfer',
            'paid_from_till' => 'nullable|boolean',
        ]);

        $fromTill = $request->boolean('paid_from_till') && $validated['payment_method'] === 'cash';
        $shiftId  = null;

        if ($fromTill) {
            $shiftId = ClerkBalancing::where('user_id', auth()->id())->where('status', 'open')->value('id');
            if (! $shiftId) {
                return back()->withInput()->withErrors(['paid_from_till' => 'Start your shift before paying an expense from the till.']);
            }
        }

        Expense::create([
            'expense_date'   => $validated['expense_date'],
            'category'       => $validated['category'],
            'description'    => $validated['description'] ?? null,
            'amount'         => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'paid_from_till' => $fromTill,
            'shift_id'       => $shiftId,
            'user_id'        => auth()->id(),
        ]);

        return redirect()->route('expenses.index')->with('success', 'Expense recorded.');
    }

    /** DELETE /expenses/{expense} — blocked once its shift is closed (it is baked into that balance). */
    public function destroy(Expense $expense)
    {
        if ($expense->shift_id && $expense->shift && ! $expense->shift->isOpen()) {
            return back()->withErrors(['expense' => 'This expense belongs to a closed shift and cannot be deleted.']);
        }

        $expense->delete();

        return back()->with('success', 'Expense deleted.');
    }
}
