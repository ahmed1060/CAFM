<?php

namespace App\Services;

use Google\Client;
use Illuminate\Support\Facades\Log;

class FirebaseNotificationService
{
    public static function send(string $title, string $body, string $token): bool
    {
        $url = config('services.firebase.url');
        $accessToken = self::getAccessToken();

        if (! $url || ! $accessToken) {
            Log::warning('FirebaseNotificationService: missing URL or access token.');

            return false;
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

            $exec = curl_exec($ch);

            curl_close($ch);

            $response = json_decode($exec, true);

            if (isset($response['name'])) {
                return true;
            }

            Log::info('FirebaseNotificationService send response', ['response' => $response]);
        } catch (\Exception $e) {
            Log::error('FirebaseNotificationService send error: ' . $e->getMessage());
        }

        return false;
    }

    private static function getAccessToken(): ?string
    {
        try {
            $client = new Client();
            $client->setAuthConfig(config('services.firebase.credentials'));
            $client->setScopes(config('services.firebase.scopes'));
            $client->fetchAccessTokenWithAssertion();

            $token = $client->getAccessToken();

            return $token['access_token'] ?? null;
        } catch (\Exception $e) {
            Log::error('FirebaseNotificationService getAccessToken error: ' . $e->getMessage());

            return null;
        }
    }
}
