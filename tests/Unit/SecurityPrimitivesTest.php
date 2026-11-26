<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Csrf;
use App\Core\Validator;
use App\Services\Crypto;
use App\Services\Notifications\TemplateRenderer;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class SecurityPrimitivesTest extends TestCase
{
    #[TestDox('Secrets are encrypted with AES-256-GCM and decrypt back; ciphertext never contains the plaintext')]
    public function testCrypto(): void
    {
        $enc = Crypto::encrypt('EAAG-secret-token');
        self::assertStringStartsWith('enc:v1:', $enc);
        self::assertStringNotContainsString('EAAG', $enc);
        self::assertSame('EAAG-secret-token', Crypto::decrypt($enc));
        self::assertNotSame($enc, Crypto::encrypt('EAAG-secret-token'), 'random IV per encryption');
    }

    #[TestDox('Download tokens are 256-bit URL-safe random strings, stored only as SHA-256')]
    public function testTokens(): void
    {
        $t = Crypto::randomToken();
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $t);
        self::assertNotSame($t, Crypto::randomToken());
        self::assertSame(64, strlen(Crypto::hashToken($t)));
    }

    #[TestDox('CSRF token verification uses constant-time comparison and rejects missing/wrong tokens')]
    public function testCsrf(): void
    {
        $_SESSION = [];
        $tok = Csrf::token();
        self::assertTrue(Csrf::verify($tok));
        self::assertFalse(Csrf::verify('wrong'));
        self::assertFalse(Csrf::verify(null));
    }

    #[TestDox('Output escaping helper neutralises XSS payloads')]
    public function testEscape(): void
    {
        self::assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', e('<script>alert(1)</script>'));
        self::assertSame('&quot; onmouseover=&quot;x', e('" onmouseover="x'));
    }

    #[TestDox('Email templates HTML-escape placeholder values; SMS keeps plain text')]
    public function testTemplateEscaping(): void
    {
        self::assertSame('Dear &lt;b&gt;X&lt;/b&gt;', TemplateRenderer::render('Dear {name}', ['name' => '<b>X</b>'], true));
        self::assertSame('Dear <b>X</b>', TemplateRenderer::render('Dear {name}', ['name' => '<b>X</b>'], false));
        self::assertSame(['A', 'B'], TemplateRenderer::orderedValues('{x} and {y}', ['x' => 'A', 'y' => 'B']));
    }

    #[TestDox('Validator enforces required, email, mobile, numeric ranges and password strength')]
    public function testValidator(): void
    {
        $v = Validator::make(['name' => '', 'email' => 'bad', 'mobile' => '123', 'age' => '200', 'pw' => 'short'],
            ['name' => 'required', 'email' => 'email', 'mobile' => 'mobile', 'age' => 'integer|between:0,130', 'pw' => 'password']);
        self::assertTrue($v->fails());
        self::assertCount(5, $v->errors());
        $ok = Validator::make(['email' => 'a@b.co', 'mobile' => '+91 98765-43210', 'pw' => 'Secret123'], ['email' => 'email', 'mobile' => 'mobile', 'pw' => 'password']);
        self::assertFalse($ok->fails());
    }
}
