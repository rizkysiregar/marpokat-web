@extends('layouts.site')
@section('title', 'Choose a new password')
@section('content')
<div class="mx-auto max-w-sm">
    <h1 class="text-2xl font-bold">Choose a new password</h1>
    <form method="post" action="{{ route('password.reset') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @error('token')<p class="error">{{ $message }}</p>@enderror
        <x-field name="password" label="New password" type="password" autocomplete="new-password" hint="At least 10 characters. Everyone signed in with the old one is signed out." />
        <button class="btn btn-primary w-full" data-busy="Changing…">Change password</button>
    </form>
</div>
@endsection
