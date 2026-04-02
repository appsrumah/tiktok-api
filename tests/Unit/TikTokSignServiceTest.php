<?php

namespace Tests\Unit;

use App\Domain\TikTokShop\Services\TikTokSignService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TikTokSignServiceTest extends TestCase
{
    private TikTokSignService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TikTokSignService();
    }

    #[Test]
    public function it_generates_deterministic_hmac_sha256_signature(): void
    {
        $appSecret = 'test_secret_key_12345';
        $path      = '/api/v1/test';
        $params    = [
            'app_key'   => 'myappkey',
            'timestamp' => '1700000000',
            'foo'       => 'bar',
        ];

        $sign1 = $this->service->generate($appSecret, $path, $params, '', 'application/json');
        $sign2 = $this->service->generate($appSecret, $path, $params, '', 'application/json');

        $this->assertSame($sign1, $sign2, 'Signature should be deterministic');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $sign1, 'Signature should be 64-char hex lowercase');
    }

    #[Test]
    public function it_excludes_sign_and_access_token_from_signing(): void
    {
        $appSecret = 'test_secret';
        $path      = '/test/path';

        $paramsWithExtras = [
            'app_key'      => 'key1',
            'timestamp'    => '1700000000',
            'sign'         => 'old_sign_value',
            'access_token' => 'secret_token',
        ];

        $paramsClean = [
            'app_key'   => 'key1',
            'timestamp' => '1700000000',
        ];

        $signWithExtras = $this->service->generate($appSecret, $path, $paramsWithExtras);
        $signClean      = $this->service->generate($appSecret, $path, $paramsClean);

        $this->assertSame($signWithExtras, $signClean, 'sign and access_token should be excluded from signing');
    }

    #[Test]
    public function it_sorts_params_alphabetically(): void
    {
        $appSecret = 'test_secret';
        $path      = '/test';

        $paramsAbc = ['app_key' => 'k', 'foo' => 'f', 'timestamp' => '123', 'zebra' => 'z'];
        $paramsZyx = ['zebra' => 'z', 'timestamp' => '123', 'foo' => 'f', 'app_key' => 'k'];

        $signAbc = $this->service->generate($appSecret, $path, $paramsAbc);
        $signZyx = $this->service->generate($appSecret, $path, $paramsZyx);

        $this->assertSame($signAbc, $signZyx, 'Param order should not affect signature');
    }

    #[Test]
    public function it_appends_body_for_json_content_type(): void
    {
        $appSecret   = 'secret123';
        $path        = '/product/202309/products/search';
        $params      = ['app_key' => 'mykey', 'timestamp' => '1700000000'];
        $body        = '{"page_size":20}';

        $signWithBody    = $this->service->generate($appSecret, $path, $params, $body, 'application/json');
        $signWithoutBody = $this->service->generate($appSecret, $path, $params, '', 'application/json');

        $this->assertNotSame($signWithBody, $signWithoutBody, 'Body should affect signature for JSON requests');
    }

    #[Test]
    public function it_does_not_append_body_for_multipart_form_data(): void
    {
        $appSecret = 'secret123';
        $path      = '/upload';
        $params    = ['app_key' => 'mykey', 'timestamp' => '1700000000'];
        $body      = 'some_binary_content';

        $signMultipart = $this->service->generate($appSecret, $path, $params, $body, 'multipart/form-data; boundary=abc');
        $signNoBody    = $this->service->generate($appSecret, $path, $params, '', 'multipart/form-data; boundary=abc');

        $this->assertSame($signMultipart, $signNoBody, 'Body should NOT affect signature for multipart/form-data');
    }

    #[Test]
    public function it_matches_expected_signature_for_known_input(): void
    {
        // Pre-computed expected value: HMAC-SHA256(mysecret + /test/pathapp_keymykey + mysecret, key=mysecret)
        $appSecret = 'mysecret';
        $path      = '/test/path';
        $params    = ['app_key' => 'mykey', 'timestamp' => '1700000000'];
        // sorted: app_key=mykey, timestamp=1700000000
        // paramString = app_keymykeytimestamp1700000000
        // input = /test/pathapp_keymykeytimestamp1700000000
        // wrapped = mysecret/test/pathapp_keymykeytimestamp1700000000mysecret
        $expected = hash_hmac('sha256', 'mysecret/test/pathapp_keymykeytimestamp1700000000mysecret', 'mysecret');

        $actual = $this->service->generate($appSecret, $path, $params);

        $this->assertSame($expected, $actual);
    }
}
