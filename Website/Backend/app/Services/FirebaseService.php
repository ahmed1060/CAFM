<?php

namespace App\Services;

use Google\Client;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FirebaseService
{
    public const ACCESS_TOKEN_CACHE_KEY = 'firebase:fcm_access_token';

    /** Google tokens live one hour; reuse one for 55 minutes. */
    public const ACCESS_TOKEN_TTL_SECONDS = 3300;

    public const CONNECT_TIMEOUT_SECONDS = 5;

    public const TIMEOUT_SECONDS = 10;

    /**
     * Send a push notification to a single device token via Firebase Cloud Messaging.
     *
     * Returns an array with:
     *   - 'success' (bool)  — true when FCM accepted the message
     *   - 'stale'   (bool)  — true when FCM says the token is expired/unregistered (safe to delete)
     *
     * @return array{success: bool, stale: bool}
     */
    public static function send(string $title, string $body, string $token): array
    {
        $result = ['success' => false, 'stale' => false];

        $url = config('services.firebase.url');

        if (! $url) {
            Log::warning('Firebase FCM URL is not configured.');

            return $result;
        }

        $accessToken = self::getAccessToken();
        if (! $accessToken) {
            Log::warning('Firebase access token could not be retrieved.');

            return $result;
        }

        $payload = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => [
                    'title' => $title,
                    'body' => $body,
                ],
            ],
        ];

        $data = json_encode($payload);

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $accessToken,
        ];

        try {
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            // P1-39 (PERF-11): a slow FCM endpoint must not hang a queue worker.
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, self::CONNECT_TIMEOUT_SECONDS);
            curl_setopt($ch, CURLOPT_TIMEOUT, self::TIMEOUT_SECONDS);

            $responseBody = curl_exec($ch);

            if ($responseBody === false) {
                Log::error('Firebase HTTP request failed: ' . curl_error($ch));
                curl_close($ch);

                return $result;
            }

            curl_close($ch);

            $response = json_decode($responseBody, true);

            if (isset($response['name'])) {
                $result['success'] = true;

                return $result;
            }

            // Detect stale / unregistered tokens so callers can prune them.
            $errorStatus = $response['error']['status'] ?? '';

            // A rejected token is dropped from the cache so the next send fetches a new one.
            if ($errorStatus === 'UNAUTHENTICATED') {
                Cache::forget(self::ACCESS_TOKEN_CACHE_KEY);
            }

            [$fcmErrorCode, $apnsReason] = self::errorCodes($response);

            if (self::isStaleTokenError($response)) {
                $result['stale'] = true;
            }

            Log::warning('Firebase FCM send failed.', [
                'status' => $errorStatus ?: 'unknown',
                'fcm_error' => $fcmErrorCode,
                'apns_reason' => $apnsReason,
                // P1-37 (BE-23): the error message only, not the whole FCM response.
                'error_message' => is_array($response) ? mb_substr((string) ($response['error']['message'] ?? ''), 0, 300) : null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error sending Firebase notification: ' . $e->getMessage(), [
                'exception' => $e,
            ]);
        }

        return $result;
    }

    /**
     * @return array{0: ?string, 1: ?string} the FCM error code and the APNs reason, when present
     */
    private static function errorCodes(mixed $response): array
    {
        $fcmErrorCode = null;
        $apnsReason = null;

        foreach (is_array($response) ? ($response['error']['details'] ?? []) : [] as $detail) {
            $type = $detail['@type'] ?? '';

            if ($type === 'type.googleapis.com/google.firebase.fcm.v1.FcmError') {
                $fcmErrorCode = $detail['errorCode'] ?? null;
            }

            if ($type === 'type.googleapis.com/google.firebase.fcm.v1.ApnsError') {
                $apnsReason = $detail['reason'] ?? null;
            }
        }

        // Fallback for older response shapes that only include errorCode on the first detail.
        if ($fcmErrorCode === null && is_array($response)) {
            $fcmErrorCode = $response['error']['details'][0]['errorCode'] ?? null;
        }

        return [$fcmErrorCode, $apnsReason];
    }

    /**
     * True when FCM says the device token itself is dead, so the caller can delete it.
     */
    public static function isStaleTokenError(mixed $response): bool
    {
        $errorStatus = is_array($response) ? ($response['error']['status'] ?? '') : '';
        [$fcmErrorCode, $apnsReason] = self::errorCodes($response);

        // P1-39 (BE-12): INVALID_ARGUMENT also means a bad payload (for example a body that
        // is too long), so it no longer deletes a working device token.
        $staleCodes = ['UNREGISTERED', 'NOT_FOUND'];
        // Token was minted for a different APNS environment (sandbox vs production).
        $staleApnsReasons = ['BadEnvironmentKeyInToken'];

        return in_array($errorStatus, $staleCodes, true)
            || in_array((string) $fcmErrorCode, $staleCodes, true)
            || in_array((string) $apnsReason, $staleApnsReasons, true);
    }

    /**
     * Retrieve an OAuth2 access token using the configured service account.
     */
    private static function getAccessToken(): ?string
    {
        // P1-39 (PERF-11): one token exchange per hour, not one per device.
        $cached = Cache::get(self::ACCESS_TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $token = self::fetchAccessToken();
        if ($token !== null) {
            Cache::put(self::ACCESS_TOKEN_CACHE_KEY, $token, self::ACCESS_TOKEN_TTL_SECONDS);
        }

        return $token;
    }

    /**
     * Exchange the service-account assertion for a new access token. Kept separate so tests
     * can count how often it runs.
     */
    protected static function fetchAccessToken(): ?string
    {
        try {
            $client = new Client();
            $client->setAuthConfig(config('services.firebase.credentials'));
            $client->setScopes(config('services.firebase.scopes', []));
            $client->fetchAccessTokenWithAssertion();

            $token = $client->getAccessToken();

            return $token['access_token'] ?? null;
        } catch (\Throwable $e) {
            Log::error('Error fetching Firebase access token: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return null;
        }
    }
}
