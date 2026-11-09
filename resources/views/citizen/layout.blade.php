@extends('layouts.app')
@section('head')
<link rel="stylesheet" href="{{ asset('css/citizen.css') }}">
@endsection
@section('body')
<div class="portal-shell citizen-shell" id="portalShell">
@include('common.sidebar')
<div class="portal-main">@include('common.topbar')
<main class="portal-content">@if(session('status'))<div class="flash-success">{{ session('status') }}</div>@endif @if($errors->any())<div class="flash-error">{{ $errors->first() }}</div>@endif @yield('portal-content')</main><footer class="portal-footer">Dirección de Protección Animal · Alcaldía del Municipio Carrizal <span>Atención ciudadana y bienestar animal</span></footer></div></div>
@include('common.notifications-drawer')
<script src="{{ asset('js/citizen.js') }}" defer></script>
@endsection
