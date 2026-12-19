<?php

namespace Tests\Unit;

use App\Services\WebhookSignature;
use PHPUnit\Framework\TestCase;

class WebhookSignatureTest extends TestCase
{
    private const SECRET = 'test-secret';

    public function test_valid_signature_passes(): void
    {
        $sig = WebhookSignature::sign(self::SECRET, 1000, '{"a":1}');
        $this->assertNull(WebhookSignature::verify(self::SECRET, $sig, '1000', '{"a":1}', 300, 1100));
    }

    public function test_tampered_body_fails(): void
    {
        $sig = WebhookSignature::sign(self::SECRET, 1000, '{"a":1}');
        $this->assertSame('signature mismatch', WebhookSignature::verify(self::SECRET, $sig, '1000', '{"a":2}', 300, 1100));
    }

    public function test_old_timestamp_is_a_replay(): void
    {
        $sig = WebhookSignature::sign(self::SECRET, 1000, '{}');
        $this->assertSame('timestamp outside tolerance', WebhookSignature::verify(self::SECRET, $sig, '1000', '{}', 300, 2000));
    }

    public function test_missing_headers_and_secret(): void
    {
        $this->assertSame('missing signature or timestamp header', WebhookSignature::verify(self::SECRET, null, '1000', '{}', 300, 1000));
        $this->assertSame('missing signature or timestamp header', WebhookSignature::verify(self::SECRET, 'sha256=x', 'abc', '{}', 300, 1000));
        $this->assertSame('webhook secret not configured', WebhookSignature::verify('', 'sha256=x', '1000', '{}', 300, 1000));
    }
}
