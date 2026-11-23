@extends('layouts.site')
@section('title', 'Sign in')
@section('content')
<div class="mx-auto max-w-sm">
    <h1 class="text-2xl font-bold">Sign in</h1>
    <form method="post" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="email" label="E-mail" type="email" autocomplete="email" maxlength="254" />
        <x-field name="password" label="Password" type="password" autocomplete="current-password" />
        <button class="btn btn-primary w-full" data-busy="Signing in…">Sign in</button>
    </form>
    <p class="mt-4 text-sm"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">New here? <a href="{{ route('register') }}">Create an account</a></p>
</div>
@endsection
