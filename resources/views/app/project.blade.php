@extends('layouts.dashboard')
@section('title', $project['name'])
@section('content')
@php($secret = session('secret'))
<div class="flex flex-wrap items-center justify-between gap-2">
    <div>
        <h1 class="text-2xl font-bold">{{ $project['name'] }}</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ $project['slug'] }} · created {{ \Illuminate\Support\Carbon::parse($project['created_at'])->toFormattedDateString() }}</p>
    </div>
    @if ($project['disabled'] ?? false)<span class="badge bg-red-100 text-red-800">Switched off</span>@else<span class="badge bg-emerald-100 text-emerald-800">Active</span>@endif
</div>

@if ($secret)
    <section class="mt-6 rounded-xl border-2 border-amber-400 bg-amber-50 p-5 dark:border-amber-600 dark:bg-amber-950" aria-labelledby="secret-title">
        <h2 id="secret-title" class="font-semibold text-amber-900 dark:text-amber-200">{{ $secret['created'] ? 'Your API secret' : 'Your new API secret' }}</h2>
        <p class="mt-1 text-sm text-amber-900 dark:text-amber-200">Copy it now and keep it in your backend, never in an app. <strong>It is not shown again.</strong>@unless($secret['created']) The old secret stops working within 30 seconds.@endunless</p>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <code id="api-secret" class="break-all rounded bg-white px-3 py-2 text-sm dark:bg-slate-900">{{ $secret['value'] }}</code>
            <button type="button" class="btn btn-secondary" data-copy="#api-secret">Copy</button>
        </div>
    </section>
@endif

<section class="card mt-6" aria-labelledby="keys-title">
    <h2 id="keys-title" class="font-semibold">Keys</h2>
    <dl class="mt-3 space-y-3 text-sm">
        <div>
            <dt class="font-medium">API key <span class="font-normal text-slate-500">(public, goes into your apps)</span></dt>
            <dd class="mt-1 flex flex-wrap items-center gap-2"><code id="api-key" class="break-all rounded bg-slate-100 px-2 py-1 dark:bg-slate-800">{{ $project['api_key'] }}</code><button type="button" class="btn btn-secondary" data-copy="#api-key">Copy</button></dd>
        </div>
        <div>
            <dt class="font-medium">API secret <span class="font-normal text-slate-500">(private, stays on your backend)</span></dt>
            <dd class="mt-1 text-slate-600 dark:text-slate-400">Hidden. It was shown once when it was created. Lost it? Make a new one.</dd>
        </div>
        <div>
            <dt class="font-medium">API address</dt>
            <dd class="mt-1"><code class="rounded bg-slate-100 px-2 py-1 dark:bg-slate-800">{{ $apiUrl }}</code></dd>
        </div>
    </dl>
    <form method="post" action="{{ route('projects.rotate', $project['id']) }}" class="mt-4 flex flex-wrap items-end gap-2" data-confirm="Make a new secret? The old one stops working within 30 seconds, so your backend must switch to the new one right away.">
        @csrf
        <div class="grow sm:max-w-xs">
            <label for="rotate-password" class="label">Your password</label>
            <input id="rotate-password" name="password" type="password" class="input" autocomplete="current-password" required>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-secondary" data-busy="Making a new secret…">Make a new secret</button>
    </form>
</section>

<section class="card mt-6" aria-labelledby="usage-title">
    <h2 id="usage-title" class="font-semibold">Usage</h2>
    <dl class="mt-3 grid grid-cols-3 gap-4 text-center">
        <div><dd class="text-2xl font-bold">{{ number_format($project['usage']['users'] ?? 0) }}</dd><dt class="text-xs text-slate-500">Users</dt></div>
        <div><dd class="text-2xl font-bold">{{ number_format($project['usage']['channels'] ?? 0) }}</dd><dt class="text-xs text-slate-500">Conversations</dt></div>
        <div><dd class="text-2xl font-bold">{{ number_format($project['usage']['messages'] ?? 0) }}</dd><dt class="text-xs text-slate-500">Messages</dt></div>
    </dl>
</section>

<section class="card mt-6" aria-labelledby="settings-title">
    <h2 id="settings-title" class="font-semibold">Settings</h2>
    <form method="post" action="{{ route('projects.update', $project['id']) }}" class="mt-3 space-y-4">
        @csrf @method('PATCH')
        <x-field name="name" label="Name" :value="$project['name']" maxlength="100" />
        <fieldset>
            <legend class="label">What your apps may do on their own</legend>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="client_can_create_dm" value="1" @checked($project['client_can_create_dm'] ?? false)> Start direct messages</label>
            <label class="mt-1 flex items-center gap-2 text-sm"><input type="checkbox" name="client_can_create_group" value="1" @checked($project['client_can_create_group'] ?? false)> Create groups</label>
            <p class="hint">Off is the safe choice: your backend decides who can talk to whom.</p>
        </fieldset>
        <button class="btn btn-primary" data-busy="Saving…">Save</button>
    </form>
</section>

<section class="card mt-6" aria-labelledby="push-title">
    <h2 id="push-title" class="font-semibold">Push notifications</h2>
    @if ($push['configured'] ?? false)
        <p class="mt-2 text-sm">Set up for Firebase project <strong>{{ $push['firebase_project_id'] ?? '—' }}</strong>@if(!empty($push['client_email'])) (<span class="font-mono">{{ $push['client_email'] }}</span>)@endif. The key itself is not shown.</p>
    @else
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Not set up. Paste the JSON key of a Firebase service account to let Marpokat notify phones about new messages.</p>
    @endif
    <form method="post" action="{{ route('projects.push.set', $project['id']) }}" class="mt-4 space-y-3">
        @csrf @method('PUT')
        <div>
            <label for="service_account" class="label">Service account key (JSON)</label>
            <textarea id="service_account" name="service_account" rows="5" class="input font-mono" required spellcheck="false" autocomplete="off"></textarea>
            @error('service_account')<p class="error">{{ $message }}</p>@enderror
            <p class="hint">Stored encrypted. It is never shown again.</p>
        </div>
        <div class="max-w-xs">
            <label for="push-password" class="label">Your password</label>
            <input id="push-password" name="password" type="password" class="input" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary">{{ ($push['configured'] ?? false) ? 'Replace the key' : 'Save the key' }}</button>
    </form>
    @if ($push['configured'] ?? false)
        <form method="post" action="{{ route('projects.push.remove', $project['id']) }}" class="mt-4 flex flex-wrap items-end gap-2" data-confirm="Remove the push credentials? Phones stop getting notifications.">
            @csrf @method('DELETE')
            <div class="max-w-xs grow"><label for="remove-password" class="label">Your password</label><input id="remove-password" name="password" type="password" class="input" autocomplete="current-password" required></div>
            <button class="btn btn-secondary">Remove the key</button>
        </form>
    @endif
</section>

<section class="card mt-6 border-red-200 dark:border-red-900" aria-labelledby="danger-title">
    <h2 id="danger-title" class="font-semibold text-red-700 dark:text-red-400">{{ ($project['disabled'] ?? false) ? 'Switch the project on' : 'Switch the project off' }}</h2>
    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ ($project['disabled'] ?? false) ? 'Your apps can connect again within 30 seconds.' : 'Your apps get an error and stop receiving messages within 30 seconds. Nothing is deleted.' }}</p>
    <form method="post" action="{{ route('projects.disable', $project['id']) }}" class="mt-4 flex flex-wrap items-end gap-2" data-confirm="{{ ($project['disabled'] ?? false) ? 'Switch the project on?' : 'Switch the project off?' }}">
        @csrf
        <input type="hidden" name="disabled" value="{{ ($project['disabled'] ?? false) ? 0 : 1 }}">
        <div class="max-w-xs grow"><label for="disable-password" class="label">Your password</label><input id="disable-password" name="password" type="password" class="input" autocomplete="current-password" required></div>
        <button class="btn {{ ($project['disabled'] ?? false) ? 'btn-primary' : 'btn-danger' }}">{{ ($project['disabled'] ?? false) ? 'Switch on' : 'Switch off' }}</button>
    </form>
</section>
@endsection
