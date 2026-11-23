@inject('turnstile', \App\Services\Turnstile::class)
@if ($turnstile->enabled())
    <div>
        <div class="cf-turnstile" data-sitekey="{{ $turnstile->siteKey() }}" data-theme="auto"></div>
        @error('captcha')<p class="error" role="alert">{{ $message }}</p>@enderror
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    </div>
@endif
