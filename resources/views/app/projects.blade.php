@extends('layouts.dashboard')
@section('title', 'Projects')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-3xl">Projects</h1>
    <a href="{{ route('projects.create') }}" class="mp-btn mp-btn--primary">New project</a>
</div>
@if (count($projects) === 0)
    <div class="card card--raised mt-6 flex flex-col items-center py-12 text-center">
        <x-logo class="size-14" aria-hidden="true" role="presentation" />
        <h2 class="mt-4 text-xl">No projects yet</h2>
        <p class="soft mt-2 max-w-sm text-sm">A project is one app with its own API key, users and conversations.</p>
        <a href="{{ route('projects.create') }}" class="mp-btn mp-btn--primary mt-5">Create your first project</a>
    </div>
@else
    <ul class="mt-6 grid gap-4 sm:grid-cols-2">
        @foreach ($projects as $project)
            <li>
                <a href="{{ route('projects.show', $project['id']) }}" class="card block no-underline transition hover:border-mp-primary hover:no-underline hover:shadow-mp">
                    <span class="flex items-start justify-between gap-2">
                        <span class="font-display text-lg font-bold text-mp-ink">{{ $project['name'] }}</span>
                        @if ($project['disabled'] ?? false)<span class="mp-badge mp-badge--danger">Off</span>@else<span class="mp-badge mp-badge--soft">Active</span>@endif
                    </span>
                    <span class="soft mt-1 block text-sm">{{ $project['slug'] }}</span>
                    <span class="mt-4 block truncate font-mono text-xs text-mp-soft">{{ $project['api_key'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
@endsection
