@extends('layouts.auth')
@section('title', 'Choose a new password')
@section('heading', 'Choose a new password')
@section('card')
<form method="post" action="{{ route('password.reset') }}" class="space-y-4">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    @error('token')<p class="error">{{ $message }}</p>@enderror
    <x-field name="password" label="New password" type="password" autocomplete="new-password" hint="At least 10 characters. Everyone signed in with the old one is signed out." />
    <button class="mp-btn mp-btn--primary w-full" data-busy="Changing…">Change password</button>
</form>
@endsection
