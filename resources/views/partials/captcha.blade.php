@php($frameId = $frameId ?? 'captchaFrame')
<div class="captcha-box f {{ $errors->has('captcha_code') ? 'bad' : '' }}" id="f-captcha">
    <label for="captcha_code">Security check (to block spam bots)</label>

    @if(!empty($usesTurnstile))
        <p class="sub">Complete the verification box below before sending your request.</p>
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
        @push('scripts')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @else
        <p class="sub">Type the 6 letters or numbers you see in the box below.</p>
        <div class="captcha-row">
            <div class="captcha-frame" id="{{ $frameId }}">
                {!! $captchaSvg ?? app(\App\Services\CaptchaService::class)->generateSvg() !!}
            </div>
            <button type="button" class="btn alt sm" data-captcha-refresh="{{ $frameId }}">
                Get a new code
            </button>
        </div>
        <input
            type="text"
            id="captcha_code"
            name="captcha_code"
            maxlength="6"
            autocomplete="off"
            autocapitalize="characters"
            placeholder="Type 6 characters"
            style="max-width:260px;text-transform:uppercase;letter-spacing:.14em;font-weight:700"
            class="{{ $errors->has('captcha_code') ? 'is-invalid' : '' }}"
            required
        >
        <p class="msg" {{ $errors->has('captcha_code') ? '' : 'hidden' }}>
            {{ $errors->first('captcha_code') ?: 'Please type the 6 characters shown above.' }}
        </p>
    @endif
</div>
