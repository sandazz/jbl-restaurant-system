@extends('layouts.app')

@section('title', 'Expense Management')

@section('content')
<div>
    <div class="mb-8">
        <h1 class="text-4xl font-bold text-gray-900">Expense Management</h1>
        <p class="text-gray-600 mt-2">Record and review business expenses</p>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
            @foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach
        </div>
    @endif

    {{-- Add expense --}}
    <form method="POST" action="{{ route('expenses.store') }}" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        @csrf
        <h2 class="text-lg font-bold text-gray-900 mb-4">Add Expense</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Date</label>
                <input type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Category</label>
                <select name="category" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    @foreach($categories as $c)
                        <option value="{{ $c }}" @selected(old('category') === $c)>{{ $c }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Amount (LKR)</label>
                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Paid By</label>
                <select name="payment_method" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    <option value="cash" @selected(old('payment_method') === 'cash')>Cash</option>
                    <option value="card" @selected(old('payment_method') === 'card')>Card</option>
                    <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Bank Transfer</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Description</label>
                <input type="text" name="description" value="{{ old('description') }}" maxlength="255" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
        </div>
        <div class="flex items-center justify-between mt-4 flex-wrap gap-3">
            <label class="text-sm text-gray-700 flex items-center gap-2">
                <input type="checkbox" name="paid_from_till" value="1" @checked(old('paid_from_till')) @disabled(!$hasOpenShift)>
                Paid in cash from the till (deducts from my open shift)
                @unless($hasOpenShift)<span class="text-xs text-gray-400">— start a shift to enable</span>@endunless
            </label>
            <button class="bg-red-600 hover:bg-red-700 text-white px-6 py-2.5 rounded-lg font-semibold text-sm">
                <i class="fas fa-plus mr-2"></i>Add Expense
            </button>
        </div>
    </form>

    {{-- Filters + totals --}}
    <form method="GET" class="flex items-end gap-3 flex-wrap mb-4">
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1">From</label>
            <input type="date" name="from" value="{{ $from->toDateString() }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1">To</label>
            <input type="date" name="to" value="{{ $to->toDateString() }}" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-500 mb-1">Category</label>
            <select name="category" class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <option value="">All</option>
                @foreach($categories as $c)
                    <option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <button class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-semibold">Filter</button>
        <div class="ml-auto text-right">
            <p class="text-xs font-semibold text-gray-500 uppercase">Total in range</p>
            <p class="text-2xl font-bold text-red-600">LKR {{ number_format($total, 2) }}</p>
        </div>
    </form>

    @if($byCategory->isNotEmpty())
        <div class="flex gap-2 flex-wrap mb-4">
            @foreach($byCategory as $row)
                <span class="px-3 py-1 rounded-full bg-gray-100 text-gray-700 text-xs font-semibold">
                    {{ $row->category }}: LKR {{ number_format($row->total, 2) }}
                </span>
            @endforeach
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Date</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Category</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Description</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Paid By</th>
                    <th class="px-6 py-3 text-left text-sm font-semibold text-gray-900">Recorded By</th>
                    <th class="px-6 py-3 text-right text-sm font-semibold text-gray-900">Amount</th>
                    <th class="px-6 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse($expenses as $expense)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 text-sm text-gray-600">{{ $expense->expense_date->format('d M Y') }}</td>
                        <td class="px-6 py-3 text-sm font-medium text-gray-900">{{ $expense->category }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600">{{ $expense->description ?: '—' }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600">
                            {{ ucfirst(str_replace('_', ' ', $expense->payment_method)) }}
                            @if($expense->paid_from_till)<span class="text-xs text-amber-600">(till)</span>@endif
                        </td>
                        <td class="px-6 py-3 text-sm text-gray-600">{{ $expense->user->name }}</td>
                        <td class="px-6 py-3 text-sm text-right font-semibold text-gray-900">LKR {{ number_format($expense->amount, 2) }}</td>
                        <td class="px-6 py-3 text-right">
                            <form method="POST" action="{{ route('expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this expense?')">
                                @csrf @method('DELETE')
                                <button class="text-red-500 hover:text-red-700 text-sm"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-10 text-center text-gray-400">No expenses in this range.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $expenses->links() }}</div>
</div>
@endsection
