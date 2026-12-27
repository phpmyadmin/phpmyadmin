<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests;

use PhpMyAdmin\File;
use PhpMyAdmin\Import\ImportSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use ReflectionProperty;

use function bin2hex;
use function file_get_contents;
use function sys_get_temp_dir;
use function tempnam;

#[CoversClass(File::class)]
class FileTest extends AbstractTestCase
{
    /**
     * Setup function for test cases
     */
    protected function setUp(): void
    {
        parent::setUp();

        ImportSettings::$charsetConversion = false;
    }

    /**
     * Test for File::getCompression
     *
     * @param string $file file string
     * @param string $mime expected mime
     */
    #[DataProvider('compressedFiles')]
    public function testMIME(string $file, string $mime): void
    {
        $arr = new File($file);
        self::assertSame($mime, $arr->getCompression());
    }

    /**
     * Test for File::getContent
     *
     * @param string $file file string
     */
    #[DataProvider('compressedFiles')]
    public function testBinaryContent(string $file, string $_mime): void
    {
        $data = '0x' . bin2hex((string) file_get_contents($file));
        $file = new File($file);
        self::assertSame($data, $file->getContent());
    }

    /**
     * Test for File::read
     *
     * @param string $file file string
     */
    #[DataProvider('compressedFiles')]
    #[RequiresPhpExtension('bz2')]
    #[RequiresPhpExtension('zip')]
    public function testReadCompressed(string $file, string $_mime): void
    {
        $file = new File($file);
        $file->setDecompressContent(true);
        $file->open();
        self::assertSame("TEST FILE\n", $file->read(100));
        $file->close();
    }

    public function testRepeatedCleanUpAfterClose(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'pma');
        self::assertIsString($path);

        $file = new File($path);
        (new ReflectionProperty(File::class, 'isTemp'))->setValue($file, true);
        $file->close();

        self::assertFileDoesNotExist($path);
        self::assertTrue($file->cleanUp());
        unset($file);
    }

    /** @return array<array{string, string}> */
    public static function compressedFiles(): array
    {
        return [
            ['./tests/test_data/test.gz', 'application/gzip'],
            ['./tests/test_data/test.bz2', 'application/bzip2'],
            ['./tests/test_data/test.zip', 'application/zip'],
        ];
    }
}
