@extends('layouts.dashboard')
@section('title', $project['name'])
@section('content')
@php($secret = session('secret'))
@php($off = $project['disabled'] ?? false)
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="min-w-0">
        <a href="{{ route('projects.index') }}" class="soft text-sm no-underline hover:underline">← Projects</a>
        <h1 class="mt-1 text-3xl">{{ $project['name'] }}</h1>
        <p class="soft text-sm">{{ $project['slug'] }} · created {{ \Illuminate\Support\Carbon::parse($project['created_at'])->toFormattedDateString() }}</p>
    </div>
    @if ($off)<span class="mp-badge mp-badge--danger">Switched off</span>@else<span class="mp-badge mp-badge--soft">Active</span>@endif
</div>

@if ($secret)
    {{-- the warm accent of the theme (the pit): something that needs attention once --}}
    <section class="mt-6 rounded-mp-lg border-2 border-mp-pit bg-mp-flesh p-5 text-mp-on-flesh" aria-labelledby="secret-title">
        <h2 id="secret-title" class="text-lg">{{ $secret['created'] ? 'Your API secret' : 'Your new API secret' }}</h2>
        <p class="mt-1 text-sm">Copy it now and keep it in your backend, never in an app. <strong>It is not shown again.</strong>@unless($secret['created']) The old secret stops working within 30 seconds.@endunless</p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <code id="api-secret" class="break-all rounded-mp-sm bg-mp-surface px-3 py-2 text-sm text-mp-ink">{{ $secret['value'] }}</code>
            <button type="button" class="mp-btn mp-btn--primary" data-copy="#api-secret">Copy</button>
        </div>
    </section>
@endif

<section class="card mt-6" aria-labelledby="keys-title">
    <span class="kicker">Keys</span>
    <h2 id="keys-title" class="sr-only">Keys</h2>
    <dl class="mt-4 space-y-4 text-sm">
        <div>
            <dt class="font-semibold">API key <span class="soft font-normal">(public, goes into your apps)</span></dt>
            <dd class="mt-1.5 flex flex-wrap items-center gap-2"><code id="api-key" class="inline-code break-all">{{ $project['api_key'] }}</code><button type="button" class="mp-btn mp-btn--ghost" data-copy="#api-key">Copy</button></dd>
        </div>
        <div>
            <dt class="font-semibold">API secret <span class="soft font-normal">(private, stays on your backend)</span></dt>
            <dd class="soft mt-1.5">Hidden. It was shown once when it was created. Lost it? Make a new one.</dd>
        </div>
        <div>
            <dt class="font-semibold">API address</dt>
            <dd class="mt-1.5"><code class="inline-code">{{ $apiUrl }}</code></dd>
        </div>
    </dl>
    <form method="post" action="{{ route('projects.rotate', $project['id']) }}" class="mt-5 flex flex-wrap items-end gap-3 border-t border-mp-line pt-5" data-confirm="Make a new secret? The old one stops working within 30 seconds, so your backend must switch to the new one right away.">
        @csrf
        <div class="grow sm:max-w-xs">
            <label for="rotate-password" class="label">Your password</label>
            <input id="rotate-password" name="password" type="password" class="mp-input" autocomplete="current-password" required>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="mp-btn mp-btn--ghost" data-busy="Making a new secret…">Make a new secret</button>
    </form>
</section>

<section class="card mt-6" aria-labelledby="usage-title">
    <span class="kicker">Usage</span>
    <h2 id="usage-title" class="sr-only">Usage</h2>
    <dl class="mt-4 grid grid-cols-3 gap-4 text-center">
        <div class="rounded-mp-md bg-mp-flesh px-2 py-4 text-mp-on-flesh"><dd class="font-display text-3xl font-extrabold">{{ number_format($project['usage']['users'] ?? 0) }}</dd><dt class="text-xs font-semibold">Users</dt></div>
        <div class="rounded-mp-md bg-mp-flesh px-2 py-4 text-mp-on-flesh"><dd class="font-display text-3xl font-extrabold">{{ number_format($project['usage']['channels'] ?? 0) }}</dd><dt class="text-xs font-semibold">Conversations</dt></div>
        <div class="rounded-mp-md bg-mp-flesh px-2 py-4 text-mp-on-flesh"><dd class="font-display text-3xl font-extrabold">{{ number_format($project['usage']['messages'] ?? 0) }}</dd><dt class="text-xs font-semibold">Messages</dt></div>
    </dl>
</section>

<section class="card mt-6" aria-labelledby="settings-title">
    <span class="kicker">Settings</span>
    <h2 id="settings-title" class="sr-only">Settings</h2>
    <form method="post" action="{{ route('projects.update', $project['id']) }}" class="mt-4 max-w-md space-y-4">
        @csrf @method('PATCH')
        <x-field name="name" label="Name" :value="$project['name']" maxlength="100" />
        <fieldset>
            <legend class="label">What your apps may do on their own</legend>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="client_can_create_dm" value="1" class="size-4 accent-[var(--mp-primary)]" @checked($project['client_can_create_dm'] ?? false)> Start direct messages</label>
            <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="client_can_create_group" value="1" class="size-4 accent-[var(--mp-primary)]" @checked($project['client_can_create_group'] ?? false)> Create groups</label>
            <p class="hint">Off is the safe choice: your backend decides who can talk to whom.</p>
        </fieldset>
        <button class="mp-btn mp-btn--primary" data-busy="Saving…">Save</button>
    </form>
</section>

<section class="card mt-6" aria-labelledby="push-title">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="kicker">Push notifications</span>
        @if ($push['configured'] ?? false)<span class="mp-badge mp-badge--soft">Set up</span>@else<span class="mp-badge mp-badge--muted">Not set up</span>@endif
    </div>
    <h2 id="push-title" class="sr-only">Push notifications</h2>
    @if ($push['configured'] ?? false)
        <p class="mt-3 text-sm">Set up for Firebase project <strong>{{ $push['firebase_project_id'] ?? '—' }}</strong>@if(!empty($push['client_email'])) (<span class="font-mono">{{ $push['client_email'] }}</span>)@endif. The key itself is not shown.</p>
    @else
        <p class="soft mt-3 text-sm">Paste the JSON key of a Firebase service account to let Marpokat notify phones about new messages.</p>
    @endif
    <form method="post" action="{{ route('projects.push.set', $project['id']) }}" class="mt-4 max-w-xl space-y-4">
        @csrf @method('PUT')
        <div>
            <label for="service_account" class="label">Service account key (JSON)</label>
            <textarea id="service_account" name="service_account" rows="5" class="mp-input font-mono text-sm" required spellcheck="false" autocomplete="off"></textarea>
            @error('service_account')<p class="error">{{ $message }}</p>@enderror
            <p class="hint">Stored encrypted. It is never shown again.</p>
        </div>
        <div class="max-w-xs">
            <label for="push-password" class="label">Your password</label>
            <input id="push-password" name="password" type="password" class="mp-input" autocomplete="current-password" required>
        </div>
        <button class="mp-btn mp-btn--primary" data-busy="Saving the key…">{{ ($push['configured'] ?? false) ? 'Replace the key' : 'Save the key' }}</button>
    </form>
    @if ($push['configured'] ?? false)
        <form method="post" action="{{ route('projects.push.remove', $project['id']) }}" class="mt-5 flex max-w-xl flex-wrap items-end gap-3 border-t border-mp-line pt-5" data-confirm="Remove the push credentials? Phones stop getting notifications.">
            @csrf @method('DELETE')
            <div class="max-w-xs grow"><label for="remove-password" class="label">Your password</label><input id="remove-password" name="password" type="password" class="mp-input" autocomplete="current-password" required></div>
            <button class="mp-btn mp-btn--ghost" data-busy="Removing…">Remove the key</button>
        </form>
    @endif
</section>

<section class="card card--danger mt-6" aria-labelledby="danger-title">
    <span class="kicker kicker--danger">Danger zone</span>
    <h2 id="danger-title" class="mt-3 text-lg">{{ $off ? 'Switch the project on' : 'Switch the project off' }}</h2>
    <p class="soft mt-1 text-sm">{{ $off ? 'Your apps can connect again within 30 seconds.' : 'Your apps get an error and stop receiving messages within 30 seconds. Nothing is deleted.' }}</p>
    <form method="post" action="{{ route('projects.disable', $project['id']) }}" class="mt-4 flex flex-wrap items-end gap-3" data-confirm="{{ $off ? 'Switch the project on?' : 'Switch the project off?' }}">
        @csrf
        <input type="hidden" name="disabled" value="{{ $off ? 0 : 1 }}">
        <div class="max-w-xs grow"><label for="disable-password" class="label">Your password</label><input id="disable-password" name="password" type="password" class="mp-input" autocomplete="current-password" required></div>
        <button class="mp-btn {{ $off ? 'mp-btn--primary' : 'mp-btn--danger' }}" data-busy="Working…">{{ $off ? 'Switch on' : 'Switch off' }}</button>
    </form>
</section>
@endsection
