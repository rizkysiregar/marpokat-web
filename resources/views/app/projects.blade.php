@extends('layouts.dashboard')
@section('title', 'Projects')
@section('content')
<div class="flex items-center justify-between">
    <h1 class="text-2xl font-bold">Projects</h1>
    <a href="{{ route('projects.create') }}" class="btn btn-primary">New project</a>
</div>
@if (count($projects) === 0)
    <div class="card mt-6 text-center">
        <h2 class="font-semibold">No projects yet</h2>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">A project is one app with its own API key, users and conversations.</p>
        <a href="{{ route('projects.create') }}" class="btn btn-primary mt-4">Create your first project</a>
    </div>
@else
    <ul class="mt-6 grid gap-4 sm:grid-cols-2">
        @foreach ($projects as $project)
            <li class="card">
                <div class="flex items-start justify-between gap-2">
                    <a href="{{ route('projects.show', $project['id']) }}" class="text-lg font-semibold">{{ $project['name'] }}</a>
                    @if ($project['disabled'] ?? false)<span class="badge bg-red-100 text-red-800">Off</span>@else<span class="badge bg-emerald-100 text-emerald-800">Active</span>@endif
                </div>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $project['slug'] }}</p>
                <p class="mt-3 truncate font-mono text-xs text-slate-600 dark:text-slate-400">{{ $project['api_key'] }}</p>
            </li>
        @endforeach
    </ul>
@endif
@endsection
