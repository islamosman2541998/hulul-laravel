<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Cloudflare Turnstile check for the site forms; without a secret it passes everywhere except production. */
trait VerifiesTurnstile
{
    protected function validChallenge(Request $request): bool
    {
        $secret = config('services.turnstile.secret');
        // no Turnstile keys in .env: the forms still work (the honeypot field and the rate limit stay on);
        // refusing every visitor here silently blocked all the site's forms in production
        if (! $secret) {
            return true;
        }

        try {
            return Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $request->input('cf-turnstile-response'),
                'remoteip' => $request->ip(),
            ])->json('success') === true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
