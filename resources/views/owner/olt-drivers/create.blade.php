@extends('owner.layouts.app')
@section('page-title', 'Add OLT Driver Profile')
@section('content')
<div class="max-w-5xl space-y-3">
    @include('owner.olt-drivers.partials.form', ['formAction' => route('owner.olt-drivers.store'), 'formMethod' => 'POST', 'submitLabel' => 'Save Driver Profile'])
</div>
@endsection
