<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') · Marpokat</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-slate-50 dark:bg-slate-950">
<header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
    <nav class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3" aria-label="Main">
        <div class="flex items-center gap-5 text-sm">
            <a href="{{ route('projects.index') }}" class="text-lg font-bold tracking-tight text-slate-900 no-underline dark:text-white">Marpokat</a>
            <a href="{{ route('projects.index') }}">Projects</a>
            <a href="{{ route('docs') }}">Docs</a>
            <a href="{{ route('account') }}">Account</a>
            @if ($account['is_platform_admin'] ?? false)<a href="{{ route('admin') }}">Admin</a>@endif
        </div>
        <div class="flex items-center gap-3 text-sm">
            <span class="hidden text-slate-500 sm:inline dark:text-slate-400">{{ $account['email'] ?? '' }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-secondary">Sign out</button></form>
        </div>
    </nav>
</header>
<main class="mx-auto max-w-5xl px-4 py-8">
    @if (! ($account['email_verified'] ?? true))
        <div role="alert" class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200">
            <span>Confirm your e-mail address to create projects. We sent a link to <strong>{{ $account['email'] }}</strong>.</span>
            <form method="post" action="{{ route('verification.resend') }}">@csrf<button class="btn btn-secondary">Send it again</button></form>
        </div>
    @endif
    @include('partials.messages')
    @yield('content')
</main>
</body>
</html>
