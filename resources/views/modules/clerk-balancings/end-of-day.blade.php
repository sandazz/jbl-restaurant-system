@extends('layouts.app')
@section('title', 'End of Day')

@section('styles')
<style>
    @media print {
        .sidebar { display: none !important; }
        .main-content { margin-left: 0 !important; }
        .print-hide { display: none !important; }
    }
</style>
@endsection

@section('content')
<div class="px-6 py-8">
    <div class="flex items-center justify-between mb-8 flex-wrap gap-4">
        <div>
            <a href="{{ route('clerk-balancings.index') }}" class="text-blue-600 hover:text-blue-800 text-sm font-semibold inline-flex items-center gap-1 mb-3 print-hide">
                <i class="fas fa-arrow-left"></i>Back to Shifts
            </a>
            <h1 class="text-4xl font-bold text-gray-900">End of Day</h1>
            <p class="text-gray-600 text-sm mt-1">{{ $date->format('l, d M Y') }}</p>
        </div>
        <form method="GET" class="flex items-center gap-2 print-hide">
            <input type="date" name="date" value="{{ $date->toDateString() }}" max="{{ now()->toDateString() }}"
                   class="border border-gray-300 rounded-lg px-3 py-2 text-sm">
            <button class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-semibold text-sm">View</button>
            <button type="button" onclick="window.print()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-semibold text-sm">
                <i class="fas fa-print"></i> Print
            </button>
        </form>
    </div>

    {{-- Highlight: total service charge --}}
    <div class="rounded-2xl bg-amber-50 border border-amber-200 p-6 mb-6 flex items-center justify-between flex-wrap gap-4">
        <div>
            <p class="text-xs font-semibold text-amber-700 uppercase tracking-wider mb-1">Total Service Charge Collected</p>
            <p class="text-4xl font-bold text-amber-900">LKR {{ number_format($summary['service_charge'], 2) }}</p>
        </div>
        <div class="text-sm text-amber-800">
            @forelse($serviceByType as $type => $row)
                <p>{{ ucfirst(str_replace('_', ' ', $type)) }}: <strong>LKR {{ number_format($row['service_charge'], 2) }}</strong> ({{ $row['orders'] }} orders)</p>
            @empty
                <p>No completed orders on this day.</p>
            @endforelse
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach([
            ['Orders', number_format($summary['orders']), 'bg-gray-400'],
            ['Net Sales (incl. service charge)', 'LKR ' . number_format($summary['total'], 2), 'bg-blue-500'],
            ['Cash Sales', 'LKR ' . number_format($summary['cash'], 2), 'bg-green-500'],
            ['Card / Transfer', 'LKR ' . number_format($summary['card'], 2), 'bg-purple-500'],
            ['Discounts Given', 'LKR ' . number_format($summary['discounts'], 2), 'bg-pink-500'],
            ['Cash In', 'LKR ' . number_format($cashIn, 2), 'bg-green-500'],
            ['Cash Out', 'LKR ' . number_format($cashOut, 2), 'bg-red-500'],
            ['Expenses', 'LKR ' . number_format($expenses, 2), 'bg-orange-500'],
        ] as [$label, $value, $bar])
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">{{ $label }}</p>
                <p class="text-2xl font-bold text-gray-900">{{ $value }}</p>
                <div class="w-8 h-1 rounded-full {{ $bar }} mt-4"></div>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <h2 class="text-lg font-bold text-gray-900">Shifts</h2>
        </div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-3 text-left font-semibold text-gray-900">Cashier</th>
                    <th class="px-6 py-3 text-left font-semibold text-gray-900">Opened</th>
                    <th class="px-6 py-3 text-left font-semibold text-gray-900">Closed</th>
                    <th class="px-6 py-3 text-right font-semibold text-gray-900">Variance</th>
                    <th class="px-6 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($shifts as $shift)
                    <tr>
                        <td class="px-6 py-3">{{ $shift->user->name }}</td>
                        <td class="px-6 py-3">{{ $shift->shift_start?->format('H:i') }}</td>
                        <td class="px-6 py-3">{{ $shift->shift_end?->format('H:i') ?? 'Still open' }}</td>
                        <td class="px-6 py-3 text-right">{{ $shift->status === 'closed' ? ucfirst($shift->variance_type) . ' LKR ' . number_format($shift->variance, 2) : '—' }}</td>
                        <td class="px-6 py-3 text-right print-hide"><a class="text-blue-600 font-semibold" href="{{ route('clerk-balancings.show', $shift) }}">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-8 text-center text-gray-400">No shifts on this day.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
