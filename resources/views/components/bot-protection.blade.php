@props(['action' => 'auth', 'theme' => 'light'])

@php
    $turnstileSiteKey = config('services.turnstile.site_key');
    $turnstileEnabled = filled($turnstileSiteKey) && filled(config('services.turnstile.secret_key'));
    $signedChallenge = \App\Support\BotChallengeToken::issue(request(), (string) $action);
@endphp

<div aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;">
    <label for="website_hp_{{ $action }}">Website</label>
    <input type="text" name="website_hp" id="website_hp_{{ $action }}" value="" tabindex="-1" autocomplete="off">
</div>

<input type="hidden" name="client_device_token" value="" data-bot-challenge="{{ $signedChallenge }}">

@if($turnstileEnabled)
    <div class="mb-3">
        <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-action="{{ $action }}" data-theme="{{ $theme }}"></div>
    </div>
    @once
        <script nonce="{{ Vite::cspNonce() }}" src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
@endif

@once
<script nonce="{{ Vite::cspNonce() }}">
    (function () {
        function populateDeviceTokens() {
            try {
                var inputs = document.querySelectorAll('input[name="client_device_token"][data-bot-challenge]');
                inputs.forEach(function (input) {
                    var challenge = input.getAttribute('data-bot-challenge') || '';
                    if (!challenge) return;
                    input.value = btoa(JSON.stringify({
                        c: challenge,
                        sw: window.screen ? window.screen.width : 0,
                        sh: window.screen ? window.screen.height : 0,
                        cd: window.screen ? window.screen.colorDepth : 0,
                        tp: navigator.maxTouchPoints || 0,
                        hc: navigator.hardwareConcurrency || 1,
                        tz: new Date().getTimezoneOffset()
                    }));
                });
            } catch (e) {}
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', populateDeviceTokens);
        } else {
            populateDeviceTokens();
        }

        document.addEventListener('submit', populateDeviceTokens, true);
    })();
</script>
@endonce
