@extends('layouts.dashboard')
@section('title', 'Admin')
@section('content')
<h1 class="text-2xl font-bold">Platform admin</h1>
<section class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6" aria-label="Totals">
    @foreach (['accounts' => 'Accounts', 'projects' => 'Projects', 'active_projects' => 'Active', 'users' => 'Chat users', 'channels' => 'Conversations', 'messages' => 'Messages'] as $key => $label)
        <div class="card text-center"><div class="text-2xl font-bold">{{ number_format($stats[$key] ?? 0) }}</div><div class="text-xs text-slate-500">{{ $label }}</div></div>
    @endforeach
</section>

<section class="card mt-6 overflow-x-auto">
    <h2 class="font-semibold">Projects</h2>
    <table class="mt-3 w-full text-left text-sm">
        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2 pr-3">Project</th><th class="pr-3">Owner</th><th class="pr-3">Status</th><th></th></tr></thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
        @foreach ($projects as $p)
            <tr>
                <td class="py-2 pr-3"><span class="font-medium">{{ $p['name'] }}</span><br><span class="text-xs text-slate-500">{{ $p['slug'] }}</span></td>
                <td class="pr-3">{{ $p['owner_email'] ?? '—' }}</td>
                <td class="pr-3">{{ ($p['disabled'] ?? false) ? 'Off' : 'Active' }}</td>
                <td class="text-right">
                    <form method="post" action="{{ route('admin.projects.disable', $p['id']) }}" data-confirm="{{ ($p['disabled'] ?? false) ? 'Switch this project on?' : 'Switch this project off?' }}">
                        @csrf <input type="hidden" name="disabled" value="{{ ($p['disabled'] ?? false) ? 0 : 1 }}">
                        <button class="btn btn-secondary">{{ ($p['disabled'] ?? false) ? 'Switch on' : 'Switch off' }}</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</section>

<section class="card mt-6 overflow-x-auto">
    <h2 class="font-semibold">Accounts</h2>
    <table class="mt-3 w-full text-left text-sm">
        <thead class="text-xs uppercase text-slate-500"><tr><th class="py-2 pr-3">Account</th><th class="pr-3">E-mail confirmed</th><th class="pr-3">Status</th><th></th></tr></thead>
        <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
        @foreach ($accounts as $a)
            <tr>
                <td class="py-2 pr-3"><span class="font-medium">{{ $a['name'] }}</span>@if($a['is_platform_admin']) <span class="badge bg-brand-100 text-brand-700">admin</span>@endif<br><span class="text-xs text-slate-500">{{ $a['email'] }}</span></td>
                <td class="pr-3">{{ $a['email_verified'] ? 'Yes' : 'No' }}</td>
                <td class="pr-3">{{ ($a['disabled'] ?? false) ? 'Disabled' : 'Active' }}</td>
                <td class="text-right">
                    @if ($a['id'] !== $account['id'])
                    <form method="post" action="{{ route('admin.accounts.disable', $a['id']) }}" data-confirm="{{ ($a['disabled'] ?? false) ? 'Enable this account?' : 'Disable this account? Its sessions end now.' }}">
                        @csrf <input type="hidden" name="disabled" value="{{ ($a['disabled'] ?? false) ? 0 : 1 }}">
                        <button class="btn btn-secondary">{{ ($a['disabled'] ?? false) ? 'Enable' : 'Disable' }}</button>
                    </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if ($next)<p class="mt-3"><a href="{{ route('admin', ['cursor' => $next]) }}">Next accounts →</a></p>@endif
</section>
@endsection
