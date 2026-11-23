@extends('layouts.auth')
@section('title', 'Sign up is closed')
@section('heading', 'Sign up is closed for now')
@section('card')
<p class="text-center">New accounts are not being opened at the moment. If you already have an account, you can still sign in.</p>
<a href="{{ route('login') }}" class="mp-btn mp-btn--primary mt-5 w-full">Sign in</a>
@endsection
