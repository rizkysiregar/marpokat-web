@extends('layouts.site')
@section('title', 'Check your e-mail')
@section('content')
<div class="mx-auto max-w-md text-center">
    <h1 class="text-2xl font-bold">Check your e-mail</h1>
    <p class="mt-3 text-slate-600 dark:text-slate-400">If <strong>{{ $email }}</strong> can be used, a message with a link to confirm it is on its way. The link works for 24 hours.</p>
    <a href="{{ route('login') }}" class="btn btn-primary mt-6">Sign in</a>
</div>
@endsection
