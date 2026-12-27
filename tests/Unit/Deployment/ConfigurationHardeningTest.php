<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Deployment;

use Careminate\Config\Contract\RepositoryInterface;
use Careminate\Deployment\Check\ConfigurationCheck;
use Careminate\Deployment\Check\HttpsConfigurationCheck;
use Careminate\Deployment\Check\PhpRuntimeCheck;
use Careminate\Deployment\Check\SessionCookieCheck;
use Careminate\Session\SessionOptions;
use PHPUnit\Framework\TestCase;

final class ConfigurationHardeningTest extends TestCase
{
    /** @param array<string,mixed> $values */
    private function checkWith(array $values): bool
    {
        $config = $this->createStub(RepositoryInterface::class);
        $config->method('get')->willReturnCallback(static fn (string $key, mixed $default = null): mixed => $values[$key] ?? $default);

        return (new ConfigurationCheck($config))->check();
    }

    public function testValidKeyRing(): void
    {
        self::assertTrue($this->checkWith(['encryption.active_id' => 'active', 'encryption.key' => base64_encode(str_repeat('a', 32)), 'encryption.previous' => ['old' => base64_encode(str_repeat('b', 32))]]));
    }

    public function testMalformedPreviousKeyRejected(): void
    {
        self::assertFalse($this->checkWith(['encryption.active_id' => 'active', 'encryption.key' => base64_encode(str_repeat('a', 32)), 'encryption.previous' => ['old' => 'invalid']]));
    }

    public function testDuplicateKeyMaterialRejected(): void
    {
        $key = base64_encode(str_repeat('a', 32));
        self::assertFalse($this->checkWith(['encryption.active_id' => 'active', 'encryption.key' => $key, 'encryption.previous' => ['old' => $key]]));
    }

    public function testRuntimeFlags(): void
    {
        self::assertTrue(PhpRuntimeCheck::accepts('0', '', '1', 'On', 'Off'));
        self::assertFalse(PhpRuntimeCheck::accepts('stderr', '0', '1', '1', '0'));
        self::assertFalse(PhpRuntimeCheck::accepts('0', '1', '1', '1', '0'));
        self::assertFalse(PhpRuntimeCheck::accepts('0', '0', '0', '1', '0'));
        self::assertFalse(PhpRuntimeCheck::accepts('0', '0', '1', '0', '0'));
        self::assertFalse(PhpRuntimeCheck::accepts('0', '0', '1', '1', '1'));
        self::assertFalse(PhpRuntimeCheck::accepts(false, '0', '1', '1', '0'));
    }

    public function testHttpsOriginPolicy(): void
    {
        self::assertTrue(HttpsConfigurationCheck::accepts('https://caremi.example.invalid'));
        self::assertFalse(HttpsConfigurationCheck::accepts('http://caremi.example.invalid'));
        self::assertFalse(HttpsConfigurationCheck::accepts('https://user:pass@caremi.example.invalid'));
        self::assertFalse(HttpsConfigurationCheck::accepts('https://caremi.example.invalid/?token=abc'));
        self::assertFalse(HttpsConfigurationCheck::accepts('https://caremi.example.invalid/#secret'));
        self::assertFalse(HttpsConfigurationCheck::accepts("https://caremi.example.invalid\n"));
    }

    public function testSessionRequiresSecureCookie(): void
    {
        self::assertTrue((new SessionCookieCheck(new SessionOptions()))->check());
        self::assertFalse((new SessionCookieCheck(new SessionOptions(secure: false)))->check());
    }
}
