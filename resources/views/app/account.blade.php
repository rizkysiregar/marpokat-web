@extends('layouts.dashboard')
@section('title', 'Account')
@section('content')
<div class="flex items-center gap-4">
    <x-avatar :name="$account['name']" :size="56" />
    <div class="min-w-0">
        <h1 class="text-3xl">{{ $account['name'] }}</h1>
        <p class="soft flex flex-wrap items-center gap-2 text-sm"><span class="break-all">{{ $account['email'] }}</span>
            @if($account['email_verified'])<span class="mp-badge mp-badge--soft">Confirmed</span>@else<span class="mp-badge mp-badge--pit">Not confirmed</span>@endif
            @if($account['is_platform_admin'])<span class="mp-badge">Admin</span>@endif
        </p>
    </div>
</div>

<section class="card mt-6">
    <span class="kicker">Profile</span>
    <form method="post" action="{{ route('account.update') }}" class="mt-4 max-w-sm space-y-4">
        @csrf @method('PATCH')
        <x-field name="name" label="Name" :value="$account['name']" maxlength="100" />
        <button class="mp-btn mp-btn--primary" data-busy="Saving…">Save</button>
    </form>
</section>
<section class="card mt-6">
    <span class="kicker">Password</span>
    <form method="post" action="{{ route('account.password') }}" class="mt-4 max-w-sm space-y-4">
        @csrf @method('PUT')
        <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" />
        <x-field name="new_password" label="New password" type="password" autocomplete="new-password" hint="At least 10 characters. Your other sessions are signed out." />
        <button class="mp-btn mp-btn--primary" data-busy="Changing…">Change password</button>
    </form>
</section>
<section class="card mt-6">
    <span class="kicker">Where you are signed in</span>
    <ul class="mt-3 divide-y divide-mp-line text-sm">
        @foreach ($sessions as $s)
            <li class="py-3"><span class="font-semibold">{{ $s['current'] ? 'This session' : 'Another session' }}</span> · {{ $s['ip'] ?: 'unknown address' }} · last used {{ \Illuminate\Support\Carbon::parse($s['last_seen_at'])->diffForHumans() }}<br><span class="soft text-xs">{{ \Illuminate\Support\Str::limit($s['user_agent'] ?? '', 90) }}</span></li>
        @endforeach
    </ul>
</section>
<section class="card mt-6">
    <span class="kicker">Recent security events</span>
    <ul class="mt-3 divide-y divide-mp-line text-sm">
        @forelse ($events as $e)
            <li class="py-3"><span class="font-semibold">{{ str_replace('_', ' ', $e['action']) }}</span>@if($e['target']) · {{ $e['target'] }}@endif · {{ $e['ip'] ?: '' }} · <span class="soft">{{ \Illuminate\Support\Carbon::parse($e['at'])->diffForHumans() }}</span></li>
        @empty
            <li class="soft py-3">Nothing yet.</li>
        @endforelse
    </ul>
</section>
@endsection
