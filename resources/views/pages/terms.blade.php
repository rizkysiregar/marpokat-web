{{--
    DRAFT. Plain-language terms written for the service as it is today (a free beta). Not reviewed by a lawyer; it has no
    governing-law, liability-cap or company clauses because those depend on who the legal entity is and where. Review and
    complete it before opening sign up to the public.
--}}
@extends('layouts.site')
@section('title', 'Terms of Service')
@section('description', 'The rules for using Marpokat.')
@section('content')
<article class="mx-auto max-w-3xl space-y-8 leading-relaxed">
    <header>
        <span class="kicker">Last updated {{ config('marpokat.legal.updated') }}</span>
        <h1 class="mt-3 text-4xl">Terms of Service</h1>
        <p class="soft mt-3 text-lg">These are the rules for using Marpokat. By creating an account or using the API you agree to them. If you do not, please do not use the service.</p>
    </header>

    <section>
        <h2 class="text-2xl">1. The service</h2>
        <p class="mt-3">Marpokat is a chat service: you create a project, and your apps use its API and SDKs to give your users direct messages, groups, media and notifications. It is offered as a <strong>beta</strong>: it can change, and it can be interrupted. It is provided <strong>as it is</strong>, without a promise that it is free of errors or always available.</p>
    </section>

    <section>
        <h2 class="text-2xl">2. Your account</h2>
        <ul class="mt-3 list-disc space-y-1 pl-6">
            <li>Give a real e-mail address that you can read, and keep your password to yourself. What happens under your account is your responsibility.</li>
            <li>Your <strong>API secret</strong> belongs on your backend only. Never put it in an app or in a place others can read. If it leaks, make a new one at once (it stops the old one within 30 seconds).</li>
            <li>An account has a limited number of projects, and the service has limits on requests and file sizes (see the <a href="{{ route('docs') }}">docs</a>). They protect everyone; do not work around them.</li>
        </ul>
    </section>

    <section>
        <h2 class="text-2xl">3. Your app and your users</h2>
        <ul class="mt-3 list-disc space-y-1 pl-6">
            <li>The people who use your app are <strong>your users</strong>. You are responsible for them, for what they send through your app, for telling them how their data is handled, and for having the right to use their data this way. See the <a href="{{ route('privacy') }}">Privacy Policy</a>.</li>
            <li>You decide who can talk to whom in your app, and you keep your own sign in: Marpokat trusts the tokens your backend signs.</li>
        </ul>
    </section>

    <section>
        <h2 class="text-2xl">4. What you may not do</h2>
        <p class="mt-3">You may not use Marpokat, or let your app use it, to:</p>
        <ul class="mt-3 list-disc space-y-1 pl-6">
            <li>break the law, or send content that is illegal in the place it is sent to or from, including content that exploits children;</li>
            <li>harass or threaten people, send spam, scams or phishing, or spread malware;</li>
            <li>attack, overload, scan or try to get around the security of the service or of other projects, or access data that is not yours;</li>
            <li>resell access to the service as a service of your own, without our written agreement;</li>
            <li>store or send information that needs end-to-end encryption, since conversations are not end-to-end encrypted.</li>
        </ul>
    </section>

    <section>
        <h2 class="text-2xl">5. Suspension and ending</h2>
        <p class="mt-3">We can switch a project off or disable an account that breaks these terms, puts the service or other people at risk, or that we must switch off by law, and we will tell you why when we can. You can switch your projects off yourself and stop using the service at any time. To have your account deleted, see the Privacy Policy.</p>
    </section>

    <section>
        <h2 class="text-2xl">6. Responsibility</h2>
        <p class="mt-3">Because the service is a free beta, we cannot promise that data will never be lost: keep what matters to you elsewhere too. To the extent the law allows, we are not responsible for losses that come from using, or not being able to use, the service. Nothing here limits responsibility that the law does not allow to be limited.</p>
    </section>

    <section>
        <h2 class="text-2xl">7. Changes</h2>
        <p class="mt-3">We may change these terms, and the service. When a change matters, we say so on the website or by e-mail before it applies. If you keep using the service after that, you accept the new terms.</p>
    </section>

    <section>
        <h2 class="text-2xl">Contact</h2>
        <p class="mt-3">@if (config('marpokat.legal.contact_email'))Questions about these terms: <a href="mailto:{{ config('marpokat.legal.contact_email') }}">{{ config('marpokat.legal.contact_email') }}</a>.@else Questions about these terms: reply to any e-mail we send you.@endif</p>
    </section>
</article>
@endsection
