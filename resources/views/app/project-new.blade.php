@extends('layouts.dashboard')
@section('title', 'New project')
@section('content')
<div class="mx-auto max-w-md">
    <h1 class="text-3xl">New project</h1>
    <p class="soft mt-2 text-sm">You get an API key for your apps and a secret for your backend. The secret is shown once.</p>
    <form method="post" action="{{ route('projects.store') }}" class="card card--raised mt-6 space-y-4">
        @csrf
        <x-field name="name" label="Name" maxlength="100" hint="The name of your app. You can change it later." />
        <x-field name="slug" label="Short name (optional)" :required="false" maxlength="63" hint="Letters, numbers and dashes. It is made from the name when left empty." />
        <button class="mp-btn mp-btn--primary w-full" data-busy="Creating your project…">Create project</button>
    </form>
</div>
@endsection
