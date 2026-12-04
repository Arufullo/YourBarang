<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleOAuth
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function authorizationUrl(string $state, string $verifier): string
    {
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    public function profile(string $code, string $verifier): array
    {
        $client = Http::acceptJson()->connectTimeout(3)->timeout(6)->withoutRedirecting();
        $token = (clone $client)->asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'authorization_code',
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $this->redirectUri(),
            'code' => $code,
            'code_verifier' => $verifier,
        ]);
        $accessToken = $token->json('access_token');
        if (! $token->successful() || ! is_string($accessToken) || $accessToken === '') {
            throw new RuntimeException('Google did not issue an access token.');
        }

        $response = $client->withToken($accessToken)->get('https://openidconnect.googleapis.com/v1/userinfo');
        $profile = $response->json();
        if (! $response->successful() || ! is_array($profile)) {
            throw new RuntimeException('Google did not return profile information.');
        }

        return $profile;
    }

    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: rtrim(config('app.url'), '/').'/auth/google/callback';
    }
}
