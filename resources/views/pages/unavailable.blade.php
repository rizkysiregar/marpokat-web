@extends('layouts.site')
@section('title', 'Temporarily unavailable')
@section('content')
<div class="mx-auto max-w-md py-16 text-center">
    <h1 class="text-2xl font-bold">We cannot reach Marpokat right now</h1>
    <p class="mt-3 text-slate-600 dark:text-slate-400">Nothing you did caused this. Wait a moment and try again.</p>
    <a href="{{ url()->current() }}" class="btn btn-secondary mt-6">Try again</a>
</div>
@endsection
