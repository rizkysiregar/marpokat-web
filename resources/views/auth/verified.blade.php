@extends('layouts.auth')
@section('title', 'E-mail confirmation')
@section('heading', $ok ? 'E-mail confirmed' : 'This link does not work')
@section('card')
@if ($ok)
    <p class="text-center">Thank you. You can create projects now.</p>
    <a href="{{ route('projects.index') }}" class="mp-btn mp-btn--primary mt-5 w-full">Go to your projects</a>
@else
    <p class="text-center">It was already used, or it is older than 24 hours. Sign in and ask for a new one.</p>
    <a href="{{ route('login') }}" class="mp-btn mp-btn--primary mt-5 w-full">Sign in</a>
@endif
@endsection
