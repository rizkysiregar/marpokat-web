@extends('layouts.dashboard')
@section('title', 'Account')
@section('content')
<h1 class="text-2xl font-bold">Account</h1>
<section class="card mt-6">
    <h2 class="font-semibold">Profile</h2>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $account['email'] }} @if($account['email_verified']) · confirmed @else · not confirmed yet @endif</p>
    <form method="post" action="{{ route('account.update') }}" class="mt-4 max-w-sm space-y-4">
        @csrf @method('PATCH')
        <x-field name="name" label="Name" :value="$account['name']" maxlength="100" />
        <button class="btn btn-primary">Save</button>
    </form>
</section>
<section class="card mt-6">
    <h2 class="font-semibold">Password</h2>
    <form method="post" action="{{ route('account.password') }}" class="mt-4 max-w-sm space-y-4">
        @csrf @method('PUT')
        <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" />
        <x-field name="new_password" label="New password" type="password" autocomplete="new-password" hint="At least 10 characters. Your other sessions are signed out." />
        <button class="btn btn-primary">Change password</button>
    </form>
</section>
<section class="card mt-6">
    <h2 class="font-semibold">Where you are signed in</h2>
    <ul class="mt-3 divide-y divide-slate-200 text-sm dark:divide-slate-800">
        @foreach ($sessions as $s)
            <li class="py-2"><span class="font-medium">{{ $s['current'] ? 'This session' : 'Another session' }}</span> · {{ $s['ip'] ?: 'unknown address' }} · last used {{ \Illuminate\Support\Carbon::parse($s['last_seen_at'])->diffForHumans() }}<br><span class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($s['user_agent'] ?? '', 90) }}</span></li>
        @endforeach
    </ul>
</section>
<section class="card mt-6">
    <h2 class="font-semibold">Recent security events</h2>
    <ul class="mt-3 divide-y divide-slate-200 text-sm dark:divide-slate-800">
        @forelse ($events as $e)
            <li class="py-2"><span class="font-medium">{{ str_replace('_', ' ', $e['action']) }}</span>@if($e['target']) · {{ $e['target'] }}@endif · {{ $e['ip'] ?: '' }} · {{ \Illuminate\Support\Carbon::parse($e['at'])->diffForHumans() }}</li>
        @empty
            <li class="py-2 text-slate-500">Nothing yet.</li>
        @endforelse
    </ul>
</section>
@endsection
