{{--
    DRAFT. This describes what the software actually does (it was written from the code), but it has not been reviewed by a
    lawyer, and it does not name a legal entity, a country or retention periods because those are decisions for the
    people who run the service. Review it before opening sign up to the public.
--}}
@extends('layouts.site')
@section('title', 'Privacy Policy')
@section('description', 'What Marpokat stores about you and your users, why, and who else handles it.')
@section('content')
<article class="mx-auto max-w-3xl space-y-8 leading-relaxed">
    <header>
        <span class="kicker">Last updated {{ config('marpokat.legal.updated') }}</span>
        <h1 class="mt-3 text-4xl">Privacy Policy</h1>
        <p class="soft mt-3 text-lg">Marpokat is a chat service that apps add to their own product. There are two groups of people in it, and we treat their data differently, so this page does too.</p>
    </header>

    <section>
        <h2 class="text-2xl">1. You, the person with a Marpokat account</h2>
        <p class="mt-3">You are the developer who signs up to this website to create projects. We keep:</p>
        <ul class="mt-3 list-disc space-y-1 pl-6">
            <li>your <strong>name</strong> and <strong>e-mail address</strong>, to run your account and to write to you about it;</li>
            <li>your <strong>password</strong>, only as a one-way hash (argon2id): we cannot read it;</li>
            <li>the <strong>sessions</strong> you are signed in with: when, from which address and browser. You see them on your account page;</li>
            <li>a <strong>log of security events</strong> of your account (sign ins, password changes, key rotations), with the address they came from. You see it on your account page too;</li>
            <li>your <strong>projects</strong>: names, public API keys, settings. The API secret and the push credentials you give us are stored <strong>encrypted</strong>, and the secret is shown to you only once.</li>
        </ul>
        <p class="mt-3">We use this to provide the service, to keep it secure (for example to refuse an address that keeps guessing passwords), and to send the e-mails you ask for or that the account needs: confirming your address, resetting a password, telling you the password was changed.</p>
    </section>

    <section>
        <h2 class="text-2xl">2. The people who use your app</h2>
        <p class="mt-3">When you use Marpokat in your app, the people who chat in your app are <strong>your</strong> users, not ours. We process their data <strong>on your behalf</strong>, to deliver their conversations, and for no other purpose. That data is:</p>
        <ul class="mt-3 list-disc space-y-1 pl-6">
            <li>the <strong>name, picture address and id</strong> your backend gives us for each user;</li>
            <li>their <strong>messages</strong>, <strong>reactions</strong>, replies, the <strong>photos, videos and files</strong> they send, and who read what;</li>
            <li>their <strong>push tokens</strong>, so that their phones can be notified.</li>
        </ul>
        <p class="mt-3"><strong>You</strong> decide who may talk to whom, you are responsible for telling your users what happens to their data, and you need a legal basis for it. We do not read the content of conversations. Access is limited to what is needed to run, secure and support the service, or to obey the law.</p>
        <p class="mt-3">Conversations are not end-to-end encrypted: the service can technically read them, which is how it can store, sync and notify. Do not use Marpokat for information that needs end-to-end encryption.</p>
    </section>

    <section>
        <h2 class="text-2xl">3. Cookies and what your browser keeps</h2>
        <ul class="mt-3 list-disc space-y-1 pl-6">
            <li>One <strong>session cookie</strong> (encrypted, kept only for your sign in) and one <strong>security cookie</strong> that protects forms. Both are necessary: without them you cannot sign in.</li>
            <li>The <strong>light or dark mode</strong> you choose is kept in your browser's storage, nowhere else.</li>
            <li>We run <strong>no advertising and no analytics</strong> on this website. When Cloudflare protects a page, it may set its own technical cookie to tell people from robots.</li>
        </ul>
    </section>

    <section>
        <h2 class="text-2xl">4. Who else handles data</h2>
        <ul class="mt-3 list-disc space-y-1 pl-6">
            <li><strong>Cloudflare</strong> carries the traffic between you and us, and runs the robot check (Turnstile) on sign up and password reset forms.</li>
            <li><strong>Google</strong>: Firebase Cloud Messaging delivers push notifications to phones, using the key you gave us for your own Firebase project; and e-mail from us is sent through Google's mail service.</li>
            <li>The service runs on <strong>servers we operate</strong>. Files are kept in our own object storage.</li>
        </ul>
        <p class="mt-3">We do not sell data, and we do not share it for advertising.</p>
    </section>

    <section>
        <h2 class="text-2xl">5. How long we keep it</h2>
        <p class="mt-3">An account and its projects are kept while the account exists. Conversations are kept until your app deletes them (a deleted message loses its content at once, and its files are removed about a day later). Operational logs are kept only for as long as needed to run and secure the service. When you ask us to delete your account, we delete the account, its projects and what belongs to them; backups age out on their normal schedule.</p>
    </section>

    <section>
        <h2 class="text-2xl">6. Your rights</h2>
        <p class="mt-3">You can ask to see, correct or delete what we hold about your account, and to export it. You can change your name and password and end your other sessions yourself, on your account page. To delete your account or a project's data{{ config('marpokat.legal.contact_email') ? ', write to' : ', contact the people who run this service. Their address is in the e-mails we send you' }}@if (config('marpokat.legal.contact_email')) <a href="mailto:{{ config('marpokat.legal.contact_email') }}">{{ config('marpokat.legal.contact_email') }}</a>@endif.</p>
        <p class="mt-3">If you are a person who uses someone's app that runs on Marpokat, ask <strong>that app</strong> first: it decides what is done with your data and can act on it.</p>
    </section>

    <section>
        <h2 class="text-2xl">7. Security</h2>
        <p class="mt-3">Passwords are hashed, secrets and push credentials are encrypted, connections use HTTPS, and sensitive actions (a new API secret, push credentials, switching a project off) ask for your password again. No system is perfectly safe; if something happens that affects your data, we will tell you.</p>
    </section>

    <section>
        <h2 class="text-2xl">8. Changes</h2>
        <p class="mt-3">When this page changes in a way that matters, we say so on the website or by e-mail. The date at the top is the date of the last change.</p>
    </section>
</article>
@endsection
