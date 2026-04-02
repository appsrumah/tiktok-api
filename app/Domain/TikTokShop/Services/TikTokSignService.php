<?php

namespace App\Domain\TikTokShop\Services;

class TikTokSignService
{
    /**
     * Generate HMAC-SHA256 hex lowercase signature per TikTok Shop Open API spec.
     *
     * Algorithm:
     * 1. Exclude 'sign' and 'access_token' from query params.
     * 2. Sort remaining keys alphabetically.
     * 3. Concatenate as {key}{value} (no separators) → param_string.
     * 4. input = path + param_string.
     * 5. If content-type is NOT multipart/form-data and body is non-empty, append body.
     * 6. wrapped = app_secret + input + app_secret.
     * 7. sign = HMAC_SHA256_HEX_LOWERCASE(wrapped, key=app_secret).
     */
    public function generate(
        string $appSecret,
        string $path,
        array $queryParams,
        string $body = '',
        string $contentType = 'application/json'
    ): string {
        // 1 & 2: exclude sign/access_token, sort alphabetically
        $params = $queryParams;
        unset($params['sign'], $params['access_token']);
        ksort($params);

        // 3: build param_string as key+value concatenation
        $paramString = '';
        foreach ($params as $key => $value) {
            $paramString .= $key . $value;
        }

        // 4: input = path + paramString
        $input = $path . $paramString;

        // 5: append body if not multipart
        if ($body !== '' && stripos($contentType, 'multipart/form-data') === false) {
            $input .= $body;
        }

        // 6 & 7: wrap with secret and compute HMAC-SHA256
        $wrapped = $appSecret . $input . $appSecret;

        return hash_hmac('sha256', $wrapped, $appSecret);
    }

    /**
     * Return current unix timestamp in seconds.
     */
    public function timestamp(): int
    {
        return time();
    }
}
