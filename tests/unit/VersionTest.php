<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests;

use PhpMyAdmin\Version;
use PHPUnit\Framework\Attributes\CoversClass;

use function defined;

#[CoversClass(Version::class)]
class VersionTest extends AbstractTestCase
{
    /**
     * Validate the current version
     */
    public function testValidateVersion(): void
    {
        self::assertIsString(Version::VERSION);
        self::assertNotEmpty(Version::VERSION); // @phpstan-ignore-line
        self::assertStringContainsString(Version::SERIES, Version::VERSION, 'x.y must be found in x.y.z');
        self::assertIsInt(Version::MAJOR);
        self::assertIsInt(Version::MINOR);
        self::assertIsInt(Version::PATCH);
        self::assertGreaterThanOrEqual(5, Version::MAJOR);
        self::assertGreaterThanOrEqual(0, Version::MINOR);
        self::assertGreaterThanOrEqual(0, Version::PATCH);
        self::assertGreaterThanOrEqual(50000, Version::ID); // @phpstan-ignore staticMethod.alreadyNarrowedType
        if (defined('VERSION_SUFFIX')) {
            self::assertIsString(VERSION_SUFFIX);
        }

        self::assertIsInt(Version::ID);
        self::assertIsString(Version::PRE_RELEASE_NAME);
        self::assertIsBool(Version::IS_DEV);
    }
}
