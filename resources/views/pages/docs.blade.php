@extends('layouts.site')
@section('title', 'Documentation')
@section('content')
<article class="mx-auto max-w-3xl space-y-10">
    <header>
        <span class="kicker">Quickstart</span>
        <h1 class="mt-3 text-4xl">From an account to a first message</h1>
        <p class="soft mt-3 text-lg">The API lives at <code class="inline-code">{{ $apiUrl }}</code>.</p>
    </header>

    <section>
        <h2 class="text-2xl">1. Create a project</h2>
        <p class="mt-3">Sign in and choose <strong>New project</strong>. You get two things:</p>
        <ul class="mt-3 list-disc space-y-1 pl-6">
            <li><code class="inline-code">api_key</code> (<code class="inline-code">mpk_…</code>): public, goes into your apps.</li>
            <li><code class="inline-code">api_secret</code> (<code class="inline-code">mps_…</code>): private, stays on your backend. It is shown <strong>once</strong>; if it is lost, make a new one.</li>
        </ul>
    </section>

    <section>
        <h2 class="text-2xl">2. Tell Marpokat about your users</h2>
        <p class="mt-3">Marpokat has no sign up of its own: your users are yours. Your backend creates them with a <em>server token</em> (a JWT signed with the secret, valid for at most 5 minutes):</p>
<pre class="code mt-4"><code>{ "server": true, "iat": 1700000000, "exp": 1700000300 }   // HS256, signed with api_secret</code></pre>
<pre class="code mt-3"><code>curl -X PUT {{ $apiUrl }}/v1/server/users/USER_ID \
  -H "X-Api-Key: mpk_..." -H "Authorization: Bearer SERVER_TOKEN" \
  -d '{"name":"Ani","avatar_url":"https://..."}'</code></pre>
    </section>

    <section>
        <h2 class="text-2xl">3. Give each app a user token</h2>
        <p class="mt-3">After your own login, your backend signs a token for that user and returns it to the app, together with the <code class="inline-code">api_key</code>:</p>
<pre class="code mt-4"><code>{ "sub": "USER_ID", "iat": 1700000000, "exp": 1700003600 }   // HS256, signed with api_secret</code></pre>
        <p class="mt-3">Ask for a new one shortly before it expires: the SDK calls your <code class="inline-code">tokenProvider</code> again by itself.</p>
    </section>

    <section>
        <h2 class="text-2xl">4. Connect from the app</h2>
        <p class="mt-3">Web (React):</p>
<pre class="code mt-3"><code>const client = new MarpokatClient({
  baseUrl: '{{ $apiUrl }}',
  apiKey: 'mpk_...',
  tokenProvider: () => fetch('/api/chat/token').then(r => r.json()).then(j => j.token),
});
// &lt;MarpokatProvider client={client}&gt; … useChannels(), useMessages(id), useSendMessage(id)</code></pre>
        <p class="mt-4">Android (Kotlin):</p>
<pre class="code mt-3"><code>val client = MarpokatClient(MarpokatOptions(
    baseUrl = "{{ $apiUrl }}", apiKey = "mpk_...",
    tokenProvider = { api.chatToken().token },
))
client.state.collect { /* channels, messages, unread */ }</code></pre>
    </section>

    <section>
        <h2 class="text-2xl">5. Start a conversation</h2>
        <p class="mt-3">Your backend decides who may talk to whom. By default, clients cannot create conversations themselves (you can allow it per project). Create a direct message with <code class="inline-code">POST /v1/server/channels/dm</code> and hand the channel id to the app.</p>
    </section>

    <section>
        <h2 class="text-2xl">Push notifications</h2>
        <p class="mt-3">Create a Firebase project for your app, create a service account key, and paste its JSON under <strong>Push notifications</strong> in your project. It is stored encrypted and never shown again. Marpokat sends a data message to the phone, and your app builds the notification.</p>
    </section>

    <section class="card">
        <h2 class="text-xl">Limits</h2>
        <ul class="mt-3 list-disc space-y-1 pl-6 text-sm">
            <li>Messages: 4000 characters; 10 attachments each; images 10 MB, videos 50 MB, other files 25 MB.</li>
            <li>Groups: 256 members. Reactions: 10 different ones per person per message.</li>
            <li>REST: 20 requests per second per user (60 burst); 100 per second for your backend.</li>
        </ul>
    </section>
</article>
@endsection
