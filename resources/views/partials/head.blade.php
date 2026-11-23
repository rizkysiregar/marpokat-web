<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#f4f7e8" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0e1811" media="(prefers-color-scheme: dark)">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
{{-- before anything is painted: the mode this person chose, if any --}}
<script src="{{ asset('theme-init.js') }}"></script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
