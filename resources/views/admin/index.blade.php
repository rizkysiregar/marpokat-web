@extends('layouts.dashboard')
@section('title', 'Admin')
@section('content')
<h1 class="text-3xl">Platform admin</h1>
<section class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6" aria-label="Totals">
    @foreach (['accounts' => 'Accounts', 'projects' => 'Projects', 'active_projects' => 'Active', 'users' => 'Chat users', 'channels' => 'Conversations', 'messages' => 'Messages'] as $key => $label)
        <div class="card p-4 text-center"><div class="font-display text-3xl font-extrabold">{{ number_format($stats[$key] ?? 0) }}</div><div class="kicker mt-1">{{ $label }}</div></div>
    @endforeach
</section>

<section class="card mt-6 overflow-x-auto">
    <span class="kicker">Projects</span>
    <table class="mt-3 w-full text-left text-sm">
        <thead class="kicker"><tr><th class="py-2 pr-3 font-bold">Project</th><th class="pr-3 font-bold">Owner</th><th class="pr-3 font-bold">Status</th><th></th></tr></thead>
        <tbody class="divide-y divide-mp-line">
        @foreach ($projects as $p)
            <tr>
                <td class="py-3 pr-3"><span class="font-semibold">{{ $p['name'] }}</span><br><span class="soft text-xs">{{ $p['slug'] }}</span></td>
                <td class="pr-3">{{ $p['owner_email'] ?? '—' }}</td>
                <td class="pr-3">@if($p['disabled'] ?? false)<span class="mp-badge mp-badge--danger">Off</span>@else<span class="mp-badge mp-badge--soft">Active</span>@endif</td>
                <td class="text-right">
                    <form method="post" action="{{ route('admin.projects.disable', $p['id']) }}" data-confirm="{{ ($p['disabled'] ?? false) ? 'Switch this project on?' : 'Switch this project off?' }}">
                        @csrf <input type="hidden" name="disabled" value="{{ ($p['disabled'] ?? false) ? 0 : 1 }}">
                        <button class="mp-btn mp-btn--ghost" data-busy="Working…">{{ ($p['disabled'] ?? false) ? 'Switch on' : 'Switch off' }}</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>

<section class="card mt-6 overflow-x-auto">
    <span class="kicker">Accounts</span>
    <table class="mt-3 w-full text-left text-sm">
        <thead class="kicker"><tr><th class="py-2 pr-3 font-bold">Account</th><th class="pr-3 font-bold">E-mail confirmed</th><th class="pr-3 font-bold">Status</th><th></th></tr></thead>
        <tbody class="divide-y divide-mp-line">
        @foreach ($accounts as $a)
            <tr>
                <td class="py-3 pr-3"><span class="flex items-center gap-3"><x-avatar :name="$a['name']" :size="32" /><span><span class="font-semibold">{{ $a['name'] }}</span>@if($a['is_platform_admin']) <span class="mp-badge">admin</span>@endif<br><span class="soft text-xs">{{ $a['email'] }}</span></span></span></td>
                <td class="pr-3">{{ $a['email_verified'] ? 'Yes' : 'No' }}</td>
                <td class="pr-3">@if($a['disabled'] ?? false)<span class="mp-badge mp-badge--danger">Disabled</span>@else<span class="mp-badge mp-badge--soft">Active</span>@endif</td>
                <td class="text-right">
                    @if ($a['id'] !== $account['id'])
                    <form method="post" action="{{ route('admin.accounts.disable', $a['id']) }}" data-confirm="{{ ($a['disabled'] ?? false) ? 'Enable this account?' : 'Disable this account? Its sessions end now.' }}">
                        @csrf <input type="hidden" name="disabled" value="{{ ($a['disabled'] ?? false) ? 0 : 1 }}">
                        <button class="mp-btn mp-btn--ghost" data-busy="Working…">{{ ($a['disabled'] ?? false) ? 'Enable' : 'Disable' }}</button>
                    </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if ($next)<p class="mt-4"><a href="{{ route('admin', ['cursor' => $next]) }}">Next accounts →</a></p>@endif
</section>
@endsection
