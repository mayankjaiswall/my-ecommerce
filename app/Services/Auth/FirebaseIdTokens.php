<?php

namespace App\Services\Auth;

use DomainException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use stdClass;
use UnexpectedValueException;

class FirebaseIdTokens
{
    private const CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    public function verify(?string $token): ?stdClass
    {
        if (! $token || strlen($token) > 8192 || ! preg_match('/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/D', $token)) {
            return null;
        }

        $project = config('firebase.web.projectId');
        abort_unless(is_string($project) && $project !== '', 503, 'Customer sign-in is unavailable.');

        [$encodedHeader] = explode('.', $token, 2);
        $header = json_decode(JWT::urlsafeB64Decode($encodedHeader));
        if (($header->alg ?? null) !== 'RS256' || ! is_string($header->kid ?? null) || $header->kid === '') {
            return null;
        }

        $certificate = $this->certificates()[$header->kid] ?? null;
        if (! is_string($certificate) || $certificate === '') {
            return null;
        }

        try {
            $claims = JWT::decode($token, new Key($certificate, 'RS256'));
        } catch (DomainException | InvalidArgumentException | UnexpectedValueException) {
            return null;
        }

        $now = time();
        if (($claims->iss ?? null) !== 'https://securetoken.google.com/'.$project
            || ($claims->aud ?? null) !== $project
            || ! is_string($claims->sub ?? null) || $claims->sub === '' || mb_strlen($claims->sub) > 128
            || ! is_int($claims->exp ?? null) || $claims->exp <= $now
            || ! is_int($claims->iat ?? null) || $claims->iat > $now
            || ! is_int($claims->auth_time ?? null) || $claims->auth_time > $claims->iat
            || isset($claims->firebase->tenant)
        ) {
            return null;
        }

        return $claims;
    }

    private function certificates(): array
    {
        $cacheKey = 'firebase.id-token-certificates';
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $response = Http::acceptJson()->timeout(5)->get(self::CERTS_URL);
        } catch (ConnectionException) {
            abort(503, 'Customer sign-in is unavailable.');
        }

        $certificates = $response->json();
        abort_unless($response->successful() && is_array($certificates) && $certificates !== [], 503, 'Customer sign-in is unavailable.');

        if (preg_match('/\bmax-age=(\d+)/i', $response->header('Cache-Control'), $matches)) {
            $ttl = (int) $matches[1] - (int) $response->header('Age');
            if ($ttl > 0) {
                Cache::put($cacheKey, $certificates, $ttl);
            }
        }

        return $certificates;
    }
}
