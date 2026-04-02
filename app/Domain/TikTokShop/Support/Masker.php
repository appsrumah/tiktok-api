<?php

namespace App\Domain\TikTokShop\Support;

class Masker
{
    /**
     * Mask a sensitive string, showing only first and last N characters.
     */
    public static function mask(string $value, int $show = 4): string
    {
        $len = mb_strlen($value);
        if ($len <= $show * 2) {
            return str_repeat('*', $len);
        }
        return mb_substr($value, 0, $show) . str_repeat('*', $len - $show * 2) . mb_substr($value, -$show);
    }

    /**
     * Mask sensitive keys in an array (e.g. query params, headers).
     */
    public static function maskArray(array $data, array $sensitiveKeys = []): array
    {
        $defaults = ['access_token', 'refresh_token', 'app_secret', 'x-tts-access-token', 'authorization'];
        $keys = array_merge($defaults, $sensitiveKeys);
        $lower = array_map('strtolower', $keys);

        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), $lower, true)) {
                $data[$key] = is_string($value) ? self::mask($value) : '***';
            }
        }
        return $data;
    }

    /**
     * Mask sensitive values inside a JSON string.
     */
    public static function maskJson(string $json, array $sensitiveKeys = []): string
    {
        $data = json_decode($json, true);
        if (! is_array($data)) {
            return $json;
        }
        return (string) json_encode(self::maskArray($data, $sensitiveKeys));
    }
}
