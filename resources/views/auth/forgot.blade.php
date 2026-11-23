@extends('layouts.site')
@section('title', 'Forgot your password')
@section('content')
<div class="mx-auto max-w-sm">
    <h1 class="text-2xl font-bold">Forgot your password?</h1>
    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Enter your e-mail and we send a link to choose a new one.</p>
    <form method="post" action="{{ route('password.request') }}" class="mt-6 space-y-4">
        @csrf
        <x-field name="email" label="E-mail" type="email" autocomplete="email" maxlength="254" />
        <button class="btn btn-primary w-full" data-busy="Sending…">Send the link</button>
    </form>
</div>
@endsection
