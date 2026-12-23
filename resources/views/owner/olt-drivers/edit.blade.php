@extends('owner.layouts.app')
@section('page-title', 'Edit OLT Driver Profile')
@section('content')
<div class="max-w-5xl space-y-3">
    @include('owner.olt-drivers.partials.form', ['formAction' => route('owner.olt-drivers.update', $driver), 'formMethod' => 'PUT', 'submitLabel' => 'Update Driver Profile'])
</div>
@endsection
