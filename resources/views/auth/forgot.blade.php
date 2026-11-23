@extends('layouts.auth')
@section('title', 'Forgot your password')
@section('heading', 'Forgot your password?')
@section('lead', 'Enter your e-mail and we send a link to choose a new one.')
@section('card')
<form method="post" action="{{ route('password.request') }}" class="space-y-4">
    @csrf
    <x-field name="email" label="E-mail" type="email" autocomplete="email" maxlength="254" />
    @include('partials.turnstile')
    <button class="mp-btn mp-btn--primary w-full" data-busy="Sending…">Send the link</button>
</form>
@endsection
@section('below')
<p><a href="{{ route('login') }}">Back to sign in</a></p>
@endsection
