@extends('layouts.site')
{{-- the messages sit above the card, in its own narrow column, not across the whole page --}}
@section('own_messages', 'yes')
@section('content')
<div class="mx-auto w-full max-w-sm">
    @include('partials.messages')
    <div class="mb-6 flex flex-col items-center text-center">
        <x-logo class="size-14" aria-hidden="true" role="presentation" />
        <h1 class="mt-4 text-3xl">@yield('heading')</h1>
        @hasSection('lead')<p class="soft mt-2 text-sm">@yield('lead')</p>@endif
    </div>
    <div class="card card--raised">
        @yield('card')
    </div>
    @hasSection('below')<div class="soft mt-5 space-y-2 text-center text-sm">@yield('below')</div>@endif
</div>
@endsection
