@extends('owner.layouts.app')
@section('page-title', 'OLT Driver Profile Details')
@section('content')
<div class="rounded-md border border-slate-200 bg-white shadow-sm p-4 space-y-3">
    <div class="flex items-center justify-between"><h2 class="text-sm font-bold text-slate-800">Driver Profile #{{ $driver }}</h2><a href="{{ route('owner.olt-drivers.edit', $driver) }}" class="h-[34px] inline-flex items-center px-3 rounded-md bg-cyan-600 text-white text-xs font-semibold">Edit</a></div>
    <p class="text-xs text-slate-500">Driver registry details will appear here after the registry database is connected.</p>
    <a href="{{ route('owner.olt-drivers.index') }}" class="text-xs font-semibold text-cyan-700">← Back to Driver Management</a>
</div>
@endsection
