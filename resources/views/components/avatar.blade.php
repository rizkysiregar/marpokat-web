@props(['name' => '', 'size' => 36, 'tone' => null])
@php
    // the avatar of the theme: a drop, with the initials, in one of five tones chosen from the name so it stays the same.
    // (No inline style: the CSP forbids it. The sizes are classes.)
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $initials = mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    $tone ??= (crc32(mb_strtolower($name)) % 5) + 1;
    $sizeClass = match ((int) $size) {
        26 => 'size-[26px] text-[10px]',
        32 => 'size-8 text-xs',
        34 => 'size-[34px] text-xs',
        40 => 'size-10 text-sm',
        56 => 'size-14 text-xl',
        default => '',
    };
@endphp
<span class="mp-avatar {{ $sizeClass }}" data-tone="{{ $tone }}" role="img" aria-label="{{ $name }}">{{ $initials }}</span>
