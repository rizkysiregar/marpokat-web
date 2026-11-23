<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Marpokat') · Marpokat</title>
    <meta name="description" content="@yield('description', 'Chat as a service: direct messages, groups, media and reactions for your app, with SDKs for web and Android.')">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
<header class="border-b border-slate-200 dark:border-slate-800">
    <nav class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4" aria-label="Main">
        <a href="{{ route('landing') }}" class="text-lg font-bold tracking-tight text-slate-900 no-underline dark:text-white">Marpokat</a>
        <div class="flex items-center gap-4 text-sm">
            <a href="{{ route('docs') }}">Docs</a>
            @if (session()->has(\App\Services\Console\ConsoleClient::SESSION_KEY))
                <a href="{{ route('projects.index') }}" class="btn btn-primary">Dashboard</a>
            @else
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}" class="btn btn-primary">Get started</a>
            @endif
        </div>
    </nav>
</header>
<main class="mx-auto max-w-5xl px-4 py-10">
    @include('partials.messages')
    @yield('content')
</main>
<footer class="border-t border-slate-200 py-6 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
    © {{ date('Y') }} Marpokat
</footer>
</body>
</html>
