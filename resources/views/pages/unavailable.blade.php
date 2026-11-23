@extends('layouts.site')
@section('title', 'Temporarily unavailable')
@section('content')
<div class="mx-auto flex max-w-md flex-col items-center py-16 text-center">
    <x-logo class="size-16 opacity-80" aria-hidden="true" role="presentation" />
    <h1 class="mt-6 text-3xl">We cannot reach Marpokat right now</h1>
    <p class="soft mt-3">Nothing you did caused this. Wait a moment and try again.</p>
    <a href="{{ url()->current() }}" class="mp-btn mp-btn--primary mt-6">Try again</a>
</div>
@endsection
