@extends('layouts.site')
@section('title', 'Create an account')
@section('content')
<div class="mx-auto max-w-sm">
    <h1 class="text-2xl font-bold">Create your account</h1>
    <form method="post" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="name" label="Your name" autocomplete="name" maxlength="100" />
        <x-field name="email" label="E-mail" type="email" autocomplete="email" maxlength="254" hint="We send a link to confirm it." />
        <x-field name="password" label="Password" type="password" autocomplete="new-password" hint="At least 10 characters." />
        <button class="btn btn-primary w-full" data-busy="Creating your account…">Create account</button>
    </form>
    <p class="mt-4 text-sm text-slate-600 dark:text-slate-400">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</div>
@endsection
