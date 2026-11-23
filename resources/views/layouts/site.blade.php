<!doctype html>
<html lang="en">
<head>
    @include('partials.head')
    <title>@yield('title', 'Marpokat') · Marpokat</title>
    <meta name="description" content="@yield('description', 'Chat as a service: direct messages, groups, media and reactions for your app, with SDKs for web and Android.')">
</head>
<body class="min-h-dvh">
<header class="border-b border-mp-line bg-mp-surface/80 backdrop-blur">
    <nav class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3" aria-label="Main">
        <x-brand />
        <div class="flex items-center gap-2 sm:gap-4">
            <a href="{{ route('docs') }}" class="nav-link" @if(request()->routeIs('docs')) aria-current="page" @endif>Docs</a>
            @include('partials.theme-toggle')
            @if (session()->has(\App\Services\Console\ConsoleClient::SESSION_KEY))
                <a href="{{ route('projects.index') }}" class="mp-btn mp-btn--primary">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="nav-link hidden sm:inline" @if(request()->routeIs('login')) aria-current="page" @endif>Sign in</a>
                @if (config('marpokat.registration_open'))
                    <a href="{{ route('register') }}" class="mp-btn mp-btn--primary">Get started</a>
                @else
                    <a href="{{ route('login') }}" class="mp-btn mp-btn--primary">Sign in</a>
                @endif
            @endif
        </div>
    </nav>
</header>
<main class="mx-auto max-w-5xl px-4 py-10">
    @unless (View::hasSection('own_messages'))
        @include('partials.messages')
    @endunless
    @yield('content')
</main>
<footer class="border-t border-mp-line py-8">
    <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 text-sm text-mp-soft">
        <x-brand />
        <nav class="flex flex-wrap items-center gap-x-5 gap-y-1" aria-label="Legal">
            <a href="{{ route('terms') }}" class="soft">Terms</a>
            <a href="{{ route('privacy') }}" class="soft">Privacy</a>
            <span>© {{ date('Y') }} Marpokat</span>
        </nav>
    </div>
</footer>
</body>
</html>
