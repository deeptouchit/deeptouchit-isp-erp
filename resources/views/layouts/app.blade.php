@extends('layouts.base')

@section('body')
    <x-tenant.trial-banner />
    @yield('content')
@endsection
