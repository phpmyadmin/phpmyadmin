<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Charsets;

use PhpMyAdmin\Charsets\Charset;
use PhpMyAdmin\Tests\AbstractTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(Charset::class)]
class CharsetTest extends AbstractTestCase
{
    public function testFromServer(): void
    {
        $serverCharset = [
            'Charset' => 'utf8',
            'Default collation' => 'utf8_general_ci',
            'Description' => 'UTF-8 Unicode',
            'Maxlen' => '3',
        ];

        $charset = Charset::fromServer($serverCharset);

        self::assertSame('utf8', $charset->getName());
        self::assertSame('utf8_general_ci', $charset->getDefaultCollation());
        self::assertSame('UTF-8 Unicode', $charset->getDescription());
        self::assertSame(3, $charset->getMaxLength());
    }

    /**
     * SHOW CHARACTER SET returns Charset, Description, Default collation, Maxlen, while
     * Charsets::loadCharsets() selects the information_schema columns as
     * Charset, Default collation, Description, Maxlen.
     *
     * @param array{Charset: string, Description: string, 'Default collation': string, Maxlen: string} $row
     */
    #[DataProvider('providerForFromServerColumnOrders')]
    public function testFromServerReadsColumnsByName(array $row): void
    {
        $charset = Charset::fromServer($row);

        self::assertSame('utf8mb4', $charset->getName());
        self::assertSame('UTF-8 Unicode', $charset->getDescription());
        self::assertSame('utf8mb4_0900_ai_ci', $charset->getDefaultCollation());
        self::assertSame(4, $charset->getMaxLength());
    }

    /**
     * Data provider for test testFromServerReadsColumnsByName()
     *
     * @return array<string, array{
     *     array{Charset: string, Description: string, 'Default collation': string, Maxlen: string}
     * }>
     */
    public static function providerForFromServerColumnOrders(): array
    {
        return [
            'SHOW CHARACTER SET order' => [
                [
                    'Charset' => 'utf8mb4',
                    'Description' => 'UTF-8 Unicode',
                    'Default collation' => 'utf8mb4_0900_ai_ci',
                    'Maxlen' => '4',
                ],
            ],
            'information_schema order' => [
                [
                    'Charset' => 'utf8mb4',
                    'Default collation' => 'utf8mb4_0900_ai_ci',
                    'Description' => 'UTF-8 Unicode',
                    'Maxlen' => '4',
                ],
            ],
        ];
    }
}
