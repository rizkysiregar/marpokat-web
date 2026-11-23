@extends('layouts.auth')
@section('title', 'Check your e-mail')
@section('heading', 'Check your e-mail')
@section('card')
<p class="text-center">If <strong class="break-all">{{ $email }}</strong> can be used, a message with a link to confirm it is on its way. The link works for 24 hours.</p>
<a href="{{ route('login') }}" class="mp-btn mp-btn--primary mt-5 w-full">Go to sign in</a>
@endsection
