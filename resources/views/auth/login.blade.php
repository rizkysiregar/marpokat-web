@extends('layouts.auth')
@section('title', 'Sign in')
@section('heading', 'Welcome back')
@section('lead', 'Sign in to manage your projects.')
@section('card')
<form method="post" action="{{ route('login') }}" class="space-y-4">
    @csrf
    <x-field name="email" label="E-mail" type="email" autocomplete="email" maxlength="254" />
    <x-field name="password" label="Password" type="password" autocomplete="current-password" />
    <button class="mp-btn mp-btn--primary w-full" data-busy="Signing in…">Sign in</button>
</form>
@endsection
@section('below')
<p><a href="{{ route('password.request') }}">Forgot your password?</a></p>
@if (config('marpokat.registration_open'))<p>New here? <a href="{{ route('register') }}">Create an account</a></p>@endif
@endsection
