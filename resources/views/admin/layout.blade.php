@extends('layouts.app')
@section('assets')
<x-portal-assets portal="admin" />
@endsection
@section('body')<div class="portal-shell admin-shell" id="portalShell">@include('common.sidebar')
<div class="portal-main">
	@include('common.topbar')
	<main class="portal-content">@if(session('status'))<div class="flash-success">{{ session('status') }}</div>@endif @if($errors->any() && ! in_array(old('profile_form'), ['email', 'password'], true))<div class="flash-error">{{ $errors->first() }}</div>@endif @yield('admin-content')</main>
	<footer class="portal-footer">Dirección de Protección Animal · Alcaldía del Municipio Carrizal <span>Administración segura del sistema</span></footer>
</div>
</div>
@include('common.notifications-drawer')
@endsection
