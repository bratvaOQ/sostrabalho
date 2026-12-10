<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseIdTokenVerifier
{
    public function verify(string $jwt, string $expectedProvider): array
    {
        $projectId = (string) config('services.firebase.project_id');
        if ($projectId === '') {
            throw new RuntimeException('Firebase project ID não configurado no Laravel.');
        }

        $parts = explode('.', $jwt);
        if (count($parts) !== 3) throw new RuntimeException('Token Firebase malformado.');
        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $header = json_decode($this->decode($encodedHeader), true);
        $claims = json_decode($this->decode($encodedPayload), true);
        if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? null) !== 'RS256' || empty($header['kid'])) {
            throw new RuntimeException('Cabeçalho do token Firebase inválido.');
        }

        $cacheKey = 'firebase_securetoken_certificates';
        $certificates = $this->getCertificates($cacheKey);
        $certificate = $certificates[$header['kid']] ?? null;

        // O Google pode rotacionar as chaves antes do vencimento do cache local.
        // Se o kid não existir, descarta o cache e consulta a lista uma única vez.
        if (!$certificate) {
            Cache::forget($cacheKey);
            $certificates = $this->getCertificates($cacheKey, true);
            $certificate = $certificates[$header['kid']] ?? null;
        }
        if (!$certificate) throw new RuntimeException('Chave de assinatura do token Firebase desconhecida.');

        $signature = $this->decode($encodedSignature);
        $publicKey = openssl_pkey_get_public($certificate);
        if (!$publicKey || openssl_verify($encodedHeader . '.' . $encodedPayload, $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('Assinatura do token Firebase inválida.');
        }

        $now = time();
        $uid = (string) ($claims['sub'] ?? '');
        if ($uid === '' || strlen($uid) > 128
            || ($claims['aud'] ?? null) !== $projectId
            || ($claims['iss'] ?? null) !== 'https://securetoken.google.com/' . $projectId
            || !isset($claims['iat'], $claims['exp'])
            || (int) $claims['iat'] > $now + 60
            || (int) $claims['exp'] < $now - 60
            || (int) $claims['exp'] <= (int) $claims['iat']) {
            throw new RuntimeException('Token Firebase expirado ou emitido para outro projeto.');
        }

        $provider = $claims['firebase']['sign_in_provider'] ?? null;
        $expected = $expectedProvider === 'google' ? 'google.com' : 'phone';
        if ($provider !== $expected) throw new RuntimeException('O método de autenticação não corresponde ao solicitado.');

        if ($expectedProvider === 'google' && (empty($claims['email']) || ($claims['email_verified'] ?? false) !== true)) {
            throw new RuntimeException('O Google precisa confirmar o endereço de e-mail.');
        }
        if ($expectedProvider === 'phone' && empty($claims['phone_number'])) {
            throw new RuntimeException('O Firebase não confirmou o número de telefone.');
        }

        return $claims;
    }

    private function getCertificates(string $cacheKey, bool $forceRefresh = false): array
    {
        $fetch = function (): array {
            $response = Http::timeout(10)->get('https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com');
            if (!$response->successful() || !is_array($response->json())) {
                throw new RuntimeException('Não foi possível obter os certificados públicos do Firebase.');
            }

            return $response->json();
        };

        if ($forceRefresh) {
            $certificates = $fetch();
            Cache::put($cacheKey, $certificates, now()->addMinutes(50));
            return $certificates;
        }

        return Cache::remember($cacheKey, now()->addMinutes(50), $fetch);
    }

    private function decode(string $value): string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
        if ($decoded === false) throw new RuntimeException('Token Firebase contém Base64 inválido.');
        return $decoded;
    }
}
