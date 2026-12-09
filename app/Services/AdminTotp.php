<?php

namespace App\Services;

class AdminTotp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $length = 20): string
    {
        $bytes = random_bytes($length);
        $bits = '';

        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $out = '';

        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) === 5) {
                $out .= self::ALPHABET[bindec($chunk)];
            }
        }

        return $out;
    }

    private static function decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret));
        $bits = '';

        foreach (str_split($secret) as $char) {
            $pos = strpos(self::ALPHABET, $char);

            if ($pos === false) {
                throw new \InvalidArgumentException('Segredo TOTP inválido.');
            }

            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $binary = '';

        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $binary .= chr(bindec($chunk));
            }
        }

        return $binary;
    }

    public static function verify(string $secret, string $code, ?int $timestamp = null): bool
    {
        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $key = self::decode($secret);
        $counter = (int) floor(($timestamp ?? time()) / 30);

        for ($offset = -1; $offset <= 1; $offset++) {
            $binCounter = pack('N2', 0, $counter + $offset);
            $hash = hash_hmac('sha1', $binCounter, $key, true);
            $index = ord($hash[19]) & 0x0f;

            $value = ((ord($hash[$index]) & 0x7f) << 24)
                | ((ord($hash[$index + 1]) & 0xff) << 16)
                | ((ord($hash[$index + 2]) & 0xff) << 8)
                | (ord($hash[$index + 3]) & 0xff);

            if (hash_equals(
                str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT),
                $code
            )) {
                return true;
            }
        }

        return false;
    }

    public static function provisioningUri(string $email, string $secret): string
    {
        $label = rawurlencode('SOS Trabalho:' . $email);

        return 'otpauth://totp/' . $label
            . '?secret=' . $secret
            . '&issuer=SOS%20Trabalho&algorithm=SHA1&digits=6&period=30';
    }
}
