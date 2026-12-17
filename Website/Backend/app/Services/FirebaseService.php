<?php

namespace App\Services;

use Google\Client;
use Illuminate\Support\Facades\Log;

class FirebaseService
{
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
            $fcmErrorCode = null;
            $apnsReason = null;

            foreach ($response['error']['details'] ?? [] as $detail) {
                $type = $detail['@type'] ?? '';

                if ($type === 'type.googleapis.com/google.firebase.fcm.v1.FcmError') {
                    $fcmErrorCode = $detail['errorCode'] ?? null;
                }

                if ($type === 'type.googleapis.com/google.firebase.fcm.v1.ApnsError') {
                    $apnsReason = $detail['reason'] ?? null;
                }
            }

            // Fallback for older response shapes that only include errorCode on the first detail.
            if ($fcmErrorCode === null) {
                $fcmErrorCode = $response['error']['details'][0]['errorCode'] ?? null;
            }

            $staleStatuses = ['UNREGISTERED', 'NOT_FOUND', 'INVALID_ARGUMENT'];
            $staleFcmCodes = ['UNREGISTERED', 'NOT_FOUND', 'INVALID_ARGUMENT'];
            // Token was minted for a different APNS environment (sandbox vs production).
            $staleApnsReasons = ['BadEnvironmentKeyInToken'];

            if (
                in_array($errorStatus, $staleStatuses, true)
                || in_array((string) $fcmErrorCode, $staleFcmCodes, true)
                || in_array((string) $apnsReason, $staleApnsReasons, true)
            ) {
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
     * Retrieve an OAuth2 access token using the configured service account.
     */
    private static function getAccessToken(): ?string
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
