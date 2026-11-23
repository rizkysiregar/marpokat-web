<!doctype html>
<html lang="en">
<head>
    @include('partials.head')
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') · Marpokat</title>
</head>
<body class="min-h-dvh">
{{-- the top bar is the "rail" of the theme: the dark skin of the avocado --}}
<header class="bg-mp-skin text-mp-on-skin">
    {{-- phone: the brand and the actions on the first row, the links under them; wider: all on one row --}}
    <nav class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3" aria-label="Main">
        <div class="order-1">
            <x-brand :onskin="true" :href="route('projects.index')" />
        </div>
        <div class="order-3 flex w-full flex-wrap items-center gap-1 sm:order-2 sm:ml-2 sm:w-auto sm:border-l sm:border-mp-on-skin/25 sm:pl-3">
            <a href="{{ route('projects.index') }}" class="bar-link" @if(request()->routeIs('projects.*')) aria-current="page" @endif>Projects</a>
            <a href="{{ route('docs') }}" class="bar-link">Docs</a>
            <a href="{{ route('account') }}" class="bar-link" @if(request()->routeIs('account*')) aria-current="page" @endif>Account</a>
            @if ($account['is_platform_admin'] ?? false)<a href="{{ route('admin') }}" class="bar-link" @if(request()->routeIs('admin*')) aria-current="page" @endif>Admin</a>@endif
        </div>
        <div class="order-2 ml-auto flex items-center gap-2 text-sm sm:order-3">
            @include('partials.theme-toggle', ['onskin' => true])
            <a href="{{ route('account') }}" class="flex items-center gap-2 no-underline hover:no-underline" aria-label="Your account, {{ $account['email'] ?? '' }}">
                <x-avatar :name="$account['name'] ?? ''" :size="34" :tone="1" />
                <span class="hidden max-w-[12rem] truncate text-mp-on-skin/80 md:inline">{{ $account['email'] ?? '' }}</span>
            </a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="mp-btn mp-btn--onskin" data-busy="Signing out…">Sign out</button></form>
        </div>
    </nav>
</header>
<main class="mx-auto max-w-5xl px-4 py-8">
    @if (! ($account['email_verified'] ?? true))
        <div role="alert" class="alert alert--warn mb-4 flex-wrap items-center justify-between">
            <span class="min-w-0 flex-1">Confirm your e-mail address to create projects. We sent a link to <strong>{{ $account['email'] }}</strong>.</span>
            <form method="post" action="{{ route('verification.resend') }}">@csrf<button class="mp-btn mp-btn--ghost" data-busy="Sending…">Send it again</button></form>
        </div>
    @endif
    @include('partials.messages')
    @yield('content')
</main>
</body>
</html>
