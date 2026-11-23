@extends('layouts.site')
@section('title', 'Chat as a service for your app')
@section('content')
<section class="py-10 text-center">
    <h1 class="mx-auto max-w-3xl text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl dark:text-white">Add chat to your app in an afternoon</h1>
    <p class="mx-auto mt-5 max-w-2xl text-lg text-slate-600 dark:text-slate-400">Direct messages, groups, photos and videos, reactions and push notifications, for your web and Android apps. Your app keeps its own users: Marpokat only carries the conversations.</p>
    <div class="mt-8 flex justify-center gap-3">
        <a href="{{ route('register') }}" class="btn btn-primary">Create a free account</a>
        <a href="{{ route('docs') }}" class="btn btn-secondary">Read the docs</a>
    </div>
</section>

<section class="mt-12 grid gap-4 sm:grid-cols-3" aria-label="Features">
    <div class="card"><h2 class="font-semibold">Realtime and reliable</h2><p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Messages arrive over WebSocket, and a phone that was offline catches up exactly once when it is back. Nothing is lost, nothing is doubled.</p></div>
    <div class="card"><h2 class="font-semibold">Media, reactions, replies</h2><p class="mt-2 text-sm text-slate-600 dark:text-slate-400">Uploads go straight to storage, thumbnails are made for you, and every conversation supports reactions, replies, edits and deletes.</p></div>
    <div class="card"><h2 class="font-semibold">SDKs for web and Android</h2><p class="mt-2 text-sm text-slate-600 dark:text-slate-400">A React hooks package and a Kotlin library handle reconnecting, syncing, offline sending and a local cache. You build the screens.</p></div>
</section>

<section class="mt-12">
    <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">How it fits together</h2>
    <ol class="mt-4 grid gap-4 sm:grid-cols-3">
        <li class="card"><span class="badge bg-brand-100 text-brand-700">1</span><h3 class="mt-2 font-semibold">Create a project</h3><p class="mt-1 text-sm text-slate-600 dark:text-slate-400">You get an API key for your apps and a secret for your backend.</p></li>
        <li class="card"><span class="badge bg-brand-100 text-brand-700">2</span><h3 class="mt-2 font-semibold">Your backend signs tokens</h3><p class="mt-1 text-sm text-slate-600 dark:text-slate-400">After your own login, it signs a short token for that user. Marpokat trusts nothing else.</p></li>
        <li class="card"><span class="badge bg-brand-100 text-brand-700">3</span><h3 class="mt-2 font-semibold">Your app connects</h3><p class="mt-1 text-sm text-slate-600 dark:text-slate-400">The SDK connects with the key and the token, and the chat screens have their data.</p></li>
    </ol>
</section>

<section class="mt-12 text-center">
    <a href="{{ route('register') }}" class="btn btn-primary">Get your API key</a>
</section>
@endsection
