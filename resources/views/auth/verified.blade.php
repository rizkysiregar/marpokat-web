@extends('layouts.site')
@section('title', 'E-mail confirmation')
@section('content')
<div class="mx-auto max-w-md text-center">
    @if ($ok)
        <h1 class="text-2xl font-bold">E-mail confirmed</h1>
        <p class="mt-3 text-slate-600 dark:text-slate-400">You can create projects now.</p>
        <a href="{{ route('projects.index') }}" class="btn btn-primary mt-6">Go to your projects</a>
    @else
        <h1 class="text-2xl font-bold">This link does not work</h1>
        <p class="mt-3 text-slate-600 dark:text-slate-400">It was already used, or it is older than 24 hours. Sign in and ask for a new one.</p>
        <a href="{{ route('login') }}" class="btn btn-primary mt-6">Sign in</a>
    @endif
</div>
@endsection
