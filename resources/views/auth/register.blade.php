@extends('layouts.auth')
@section('title', 'Create an account')
@section('heading', 'Create your account')
@section('lead', 'Free while you build. No card needed.')
@section('card')
<form method="post" action="{{ route('register') }}" class="space-y-4">
    @csrf
    <x-field name="name" label="Your name" autocomplete="name" maxlength="100" />
    <x-field name="email" label="E-mail" type="email" autocomplete="email" maxlength="254" hint="We send a link to confirm it." />
    <x-field name="password" label="Password" type="password" autocomplete="new-password" hint="At least 10 characters." />
    @include('partials.turnstile')
    <p class="hint">By creating an account you agree to the <a href="{{ route('terms') }}">Terms</a> and the <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>
    <button class="mp-btn mp-btn--primary w-full" data-busy="Creating your account…">Create account</button>
</form>
@endsection
@section('below')
<p>Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
