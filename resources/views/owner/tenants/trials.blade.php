@extends('layouts.owner')

@section('title', 'Trial Management')

@section('content')
<div class="space-y-4">
    <div class="bg-white rounded-lg border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-lg bg-pink-50 text-pink-600 flex items-center justify-center"><i class="fas fa-clock"></i></span>
            <h1 class="text-base font-bold text-slate-900">Free Trial Management</h1>
        </div>
        <div class="flex flex-wrap gap-1.5">
            @foreach(['all' => 'All', 'active' => 'Active', 'expired' => 'Expired', 'converted' => 'Converted'] as $key => $label)
                <a href="{{ route('owner.trials.index', ['status' => $key]) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-semibold {{ $statusFilter === $key ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
        <div class="bg-white rounded-lg border border-slate-200 p-3">
            <p class="text-[10px] font-semibold uppercase text-slate-500">Active Trials</p>
            <p class="text-lg font-bold text-slate-900 mt-0.5">{{ $metrics['active'] }}</p>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-3">
            <p class="text-[10px] font-semibold uppercase text-slate-500">Expiring Soon (24h)</p>
            <p class="text-lg font-bold text-amber-600 mt-0.5">{{ $metrics['expiring_soon'] }}</p>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-3">
            <p class="text-[10px] font-semibold uppercase text-slate-500">Expired Trials</p>
            <p class="text-lg font-bold text-rose-600 mt-0.5">{{ $metrics['expired'] }}</p>
        </div>
        <div class="bg-white rounded-lg border border-slate-200 p-3">
            <p class="text-[10px] font-semibold uppercase text-slate-500">Converted to Paid</p>
            <p class="text-lg font-bold text-emerald-600 mt-0.5">{{ $metrics['converted'] }}</p>
        </div>
    </div>

    <div class="bg-white rounded-md border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto m-[3px]">
            <table class="saas-table">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Selected Plan</th>
                        <th>Trial Started</th>
                        <th>Trial Expires</th>
                        <th class="no-sort">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($trials as $trial)
                        @php
                            $isConverted = $trial->status === 'active';
                            $isExpired = !$isConverted && $trial->subscription_expires_at && $trial->subscription_expires_at->isPast();
                        @endphp
                        <tr>
                            <td class="font-semibold text-slate-900">{{ $trial->company_name ?? $trial->name }}</td>
                            <td class="text-center">{{ $trial->phone }}</td>
                            <td>{{ $trial->email }}</td>
                            <td class="text-center">{{ $trial->plan?->name ?? '-' }}</td>
                            <td class="text-center">{{ $trial->created_at?->format('d M Y') }}</td>
                            <td class="text-center">{{ $trial->subscription_expires_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td class="text-center">
                                @if($isConverted)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">Converted</span>
                                @elseif($isExpired)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700">Expired</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700">Active Trial</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-500">No trial tenants found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($trials->hasPages())
            <div class="p-3 border-t border-slate-100">{{ $trials->links() }}</div>
        @endif
    </div>
</div>
@endsection
