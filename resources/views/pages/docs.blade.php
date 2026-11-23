@extends('layouts.site')
@section('title', 'Documentation')
@section('content')
<article class="mx-auto max-w-3xl space-y-8">
    <header>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Quickstart</h1>
        <p class="mt-2 text-slate-600 dark:text-slate-400">From an account to a first message. The API lives at <code>{{ $apiUrl }}</code>.</p>
    </header>

    <section>
        <h2 class="text-xl font-semibold">1. Create a project</h2>
        <p class="mt-2">Sign in, choose <strong>New project</strong>. You get two things:</p>
        <ul class="mt-2 list-disc space-y-1 pl-6">
            <li><code>api_key</code> (<code>mpk_…</code>): public, goes into your apps.</li>
            <li><code>api_secret</code> (<code>mps_…</code>): private, stays on your backend. It is shown <strong>once</strong>; if it is lost, rotate it.</li>
        </ul>
    </section>

    <section>
        <h2 class="text-xl font-semibold">2. Tell Marpokat about your users</h2>
        <p class="mt-2">Marpokat has no sign up of its own: your users are yours. Your backend creates them with a <em>server token</em> (a JWT signed with the secret, valid for at most 5 minutes):</p>
<pre class="code mt-3"><code>{ "server": true, "iat": 1700000000, "exp": 1700000300 }   // HS256, signed with api_secret</code></pre>
<pre class="code mt-3"><code>curl -X PUT {{ $apiUrl }}/v1/server/users/USER_ID \
  -H "X-Api-Key: mpk_..." -H "Authorization: Bearer SERVER_TOKEN" \
  -d '{"name":"Ani","avatar_url":"https://..."}'</code></pre>
    </section>

    <section>
        <h2 class="text-xl font-semibold">3. Give each app a user token</h2>
        <p class="mt-2">After your own login, your backend signs a token for that user and returns it to the app, together with the <code>api_key</code>:</p>
<pre class="code mt-3"><code>{ "sub": "USER_ID", "iat": 1700000000, "exp": 1700003600 }   // HS256, signed with api_secret</code></pre>
        <p class="mt-2">Ask for a new one shortly before it expires: the SDK calls your <code>tokenProvider</code> again by itself.</p>
    </section>

    <section>
        <h2 class="text-xl font-semibold">4. Connect from the app</h2>
        <p class="mt-2">Web (React):</p>
<pre class="code mt-3"><code>const client = new MarpokatClient({
  baseUrl: '{{ $apiUrl }}',
  apiKey: 'mpk_...',
  tokenProvider: () => fetch('/api/chat/token').then(r => r.json()).then(j => j.token),
});
// &lt;MarpokatProvider client={client}&gt; … useChannels(), useMessages(id), useSendMessage(id)</code></pre>
        <p class="mt-3">Android (Kotlin):</p>
<pre class="code mt-3"><code>val client = MarpokatClient(MarpokatOptions(
    baseUrl = "{{ $apiUrl }}", apiKey = "mpk_...",
    tokenProvider = { api.chatToken().token },
))
client.state.collect { /* channels, messages, unread */ }</code></pre>
    </section>

    <section>
        <h2 class="text-xl font-semibold">5. Start a conversation</h2>
        <p class="mt-2">Your backend decides who may talk to whom. By default, clients cannot create conversations themselves (you can allow it per project). Create a direct message with <code>POST /v1/server/channels/dm</code> and hand the channel id to the app.</p>
    </section>

    <section>
        <h2 class="text-xl font-semibold">Push notifications</h2>
        <p class="mt-2">Create a Firebase project for your app, create a service account key, and paste its JSON under <strong>Push notifications</strong> in your project. It is stored encrypted and never shown again. Marpokat sends a data message to the phone, and your app builds the notification.</p>
    </section>

    <section>
        <h2 class="text-xl font-semibold">Limits</h2>
        <ul class="mt-2 list-disc space-y-1 pl-6">
            <li>Messages: 4000 characters; 10 attachments each; images 10 MB, videos 50 MB, other files 25 MB.</li>
            <li>Groups: 256 members. Reactions: 10 different ones per person per message.</li>
            <li>REST: 20 requests per second per user (60 burst); 100 per second for your backend.</li>
        </ul>
    </section>
</article>
@endsection
