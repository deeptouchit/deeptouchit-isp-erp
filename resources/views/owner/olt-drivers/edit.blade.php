@extends('owner.layouts.app')
@section('page-title', 'Edit OLT Driver Profile')
@section('content')
<div class="w-full max-w-5xl mx-auto space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-lg border border-slate-200 shadow-xs">
        <div class="flex items-center gap-2.5 min-w-0"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-amber-100 bg-amber-50 text-amber-600"><i class="fas fa-pen-to-square text-xs"></i></span><div class="min-w-0"><h2 class="truncate text-sm font-bold text-slate-900 tracking-tight">Edit OLT Driver Profile</h2></div></div>
        <a href="{{ route('owner.olt-drivers.index') }}" class="inline-flex h-[34px] items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-100"><i class="fas fa-arrow-left text-[10px]"></i><span>Back to List</span></a>
    </div>
    @include('owner.olt-drivers.partials.form', ['driver' => $driver, 'formAction' => route('owner.olt-drivers.update', $driver), 'formMethod' => 'PUT', 'submitLabel' => 'Update Driver Profile'])
</div>
@endsection
