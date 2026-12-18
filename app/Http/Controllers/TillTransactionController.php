<?php

namespace App\Http\Controllers;

use App\Models\ClerkBalancing;
use App\Models\TillTransaction;
use Illuminate\Http\Request;

class TillTransactionController extends Controller
{
    /** POST /till/transactions — record cash in / cash out against the cashier's open shift. */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type'   => 'required|in:in,out',
            'amount' => 'required|numeric|min:0.01|max:99999999',
            'reason' => 'required|string|max:255',
        ]);

        $shift = ClerkBalancing::where('user_id', auth()->id())->where('status', 'open')->first();

        if (! $shift) {
            $message = 'Start your shift before recording cash in/out.';
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : back()->withErrors(['till' => $message]);
        }

        TillTransaction::create($validated + ['shift_id' => $shift->id, 'user_id' => auth()->id()]);

        $label = $validated['type'] === 'in' ? 'Cash in' : 'Cash out';
        $message = $label . ' of Rs. ' . number_format($validated['amount'], 2) . ' recorded.';

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $message])
            : back()->with('success', $message);
    }

    /** GET /till/current — cash in/out totals for the cashier's open shift. */
    public function current()
    {
        $shift = ClerkBalancing::where('user_id', auth()->id())->where('status', 'open')->first();
        if (! $shift) {
            return response()->json(['open' => false]);
        }

        $tx = TillTransaction::where('shift_id', $shift->id)->latest()->take(10)->get(['type', 'amount', 'reason', 'created_at']);

        return response()->json([
            'open'      => true,
            'cash_in'   => (float) TillTransaction::where('shift_id', $shift->id)->where('type', 'in')->sum('amount'),
            'cash_out'  => (float) TillTransaction::where('shift_id', $shift->id)->where('type', 'out')->sum('amount'),
            'recent'    => $tx,
        ]);
    }
}
