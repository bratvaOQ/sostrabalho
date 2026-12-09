<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DialogflowService
{
    public function detectIntent(string $message, string $sessionId): array
    {
        $projectId = (string) config('services.dialogflow.project_id');
        $credentialsPath = (string) config('services.dialogflow.credentials');
        $language = (string) config('services.dialogflow.language', 'pt-BR');

        if ($projectId === '' || $credentialsPath === '' || !is_file($credentialsPath)) {
            throw new RuntimeException('Dialogflow não está configurado no servidor.');
        }

        $credentials = json_decode((string) file_get_contents($credentialsPath), true);
        if (!is_array($credentials) || empty($credentials['client_email']) || empty($credentials['private_key'])) {
            throw new RuntimeException('Credencial do Dialogflow inválida.');
        }

        $token = Cache::remember('dialogflow_access_token', now()->addMinutes(50), function () use ($credentials) {
            $now = time();
            $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64Url(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/dialogflow',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));
            $unsigned = $header . '.' . $claims;
            $key = openssl_pkey_get_private($credentials['private_key']);
            if (!$key || !openssl_sign($unsigned, $signature, $key, OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Não foi possível assinar a autenticação do Dialogflow.');
            }
            $jwt = $unsigned . '.' . $this->base64Url($signature);
            $response = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);
            if (!$response->successful() || !$response->json('access_token')) {
                throw new RuntimeException('Falha ao autenticar no Google Dialogflow.');
            }
            return $response->json('access_token');
        });

        $url = 'https://dialogflow.googleapis.com/v2/projects/' . rawurlencode($projectId)
            . '/agent/sessions/' . rawurlencode($sessionId) . ':detectIntent';
        $response = Http::withToken($token)->acceptJson()->timeout(25)->post($url, [
            'queryInput' => [
                'text' => ['text' => $message, 'languageCode' => $language],
            ],
        ]);

        if (!$response->successful()) {
            if ($response->status() === 401) Cache::forget('dialogflow_access_token');
            throw new RuntimeException('O Dialogflow não respondeu corretamente. Verifique a API e as permissões no Google Cloud.');
        }

        $result = $response->json('queryResult', []);
        return [
            'reply' => (string) ($result['fulfillmentText'] ?? ''),
            'intent' => $result['intent']['displayName'] ?? null,
            'confidence' => $result['intentDetectionConfidence'] ?? null,
        ];
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
