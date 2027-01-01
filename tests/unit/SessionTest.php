<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests;

use PhpMyAdmin\Session;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

use function hex2bin;

#[CoversClass(Session::class)]
final class SessionTest extends TestCase
{
    public function testSecure(): void
    {
        /** @psalm-suppress WeakRandom */
        Session::secure(new Randomizer(new Mt19937(42)));

        self::assertSame('66dce15fb33deacb5c0362f30e95f52e', $_SESSION[' PMA_token ']);
        self::assertSame(hex2bin('6af463bb47d499c7bcae4199142ccb98'), $_SESSION[' HMAC_secret ']);
    }
}
