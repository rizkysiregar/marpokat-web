@props(['href' => null, 'onskin' => false])
<a href="{{ $href ?? route('landing') }}" class="flex items-center gap-2.5 no-underline hover:no-underline" aria-label="Marpokat, home">
    <x-logo class="size-9" aria-hidden="true" role="presentation" />
    <span class="font-display text-[22px] leading-none font-extrabold tracking-tight {{ $onskin ? 'text-mp-on-skin' : 'text-mp-ink' }}">marpokat</span>
</a>
