<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests;

use PhpMyAdmin\Config;
use PhpMyAdmin\Encoding;
use PhpMyAdmin\Exceptions\EncodingConversionFailure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

use function _setlocale;
use function file_get_contents;
use function file_put_contents;
use function function_exists;
use function mb_convert_encoding;
use function mb_convert_kana;
use function setlocale;
use function unlink;

use const LC_ALL;
use const PHP_INT_SIZE;

#[CoversClass(Encoding::class)]
#[Medium]
class EncodingTest extends AbstractTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Encoding::initEngine();
    }

    /**
     * Test for Encoding::convertString
     */
    public function testNoConversion(): void
    {
        self::assertSame(
            'test',
            Encoding::convertString('UTF-8', 'UTF-8', 'test'),
        );
    }

    public function testInvalidConversion(): void
    {
        Encoding::setEngine(Encoding::ENGINE_NONE);
        self::assertSame(
            'test',
            Encoding::convertString('UTF-8', 'anything', 'test'),
        );
    }

    /**
     * This group is used on debian packaging to exclude the test
     *
     * @see https://bugs.debian.org/cgi-bin/bugreport.cgi?bug=854821#27
     */
    #[Group('extension-iconv')]
    #[RequiresPhpExtension('iconv')]
    public function testIconv(): void
    {
        // Set PHP native locale
        if (function_exists('setlocale') && setlocale(0, 'POSIX') === false) {
            self::markTestSkipped('native setlocale failed');
        }

        _setlocale(LC_ALL, 'POSIX');

        $config = Config::getInstance();
        if (PHP_INT_SIZE === 8) {
            $config->set('IconvExtraParams', '//TRANSLIT');
            Encoding::setEngine(Encoding::ENGINE_ICONV);
            self::assertSame(
                "This is the Euro symbol 'EUR'.",
                Encoding::convertString(
                    'UTF-8',
                    'ISO-8859-1',
                    "This is the Euro symbol '€'.",
                ),
            );
        } elseif (PHP_INT_SIZE === 4) {
            // NOTE: this does not work on 32bit systems and requires "//IGNORE"
            // NOTE: or it will throw "iconv(): Detected an illegal character in input string"
            $config->set('IconvExtraParams', '//TRANSLIT//IGNORE');
            Encoding::setEngine(Encoding::ENGINE_ICONV);
            self::assertSame(
                "This is the Euro symbol ''.",
                Encoding::convertString(
                    'UTF-8',
                    'ISO-8859-1',
                    "This is the Euro symbol '€'.",
                ),
            );
        }
    }

    public function testMbstring(): void
    {
        Encoding::setEngine(Encoding::ENGINE_MBSTRING);
        self::assertSame(
            "This is the Euro symbol '?'.",
            Encoding::convertString(
                'UTF-8',
                'ISO-8859-1',
                "This is the Euro symbol '€'.",
            ),
        );
    }

    /**
     * Test for kanjiChangeOrder
     */
    public function testChangeOrder(): void
    {
        self::assertSame('ASCII,SJIS,EUC-JP,JIS', Encoding::getKanjiEncodings());
        Encoding::kanjiChangeOrder();
        self::assertSame('ASCII,EUC-JP,SJIS,JIS', Encoding::getKanjiEncodings());
        Encoding::kanjiChangeOrder();
        self::assertSame('ASCII,SJIS,EUC-JP,JIS', Encoding::getKanjiEncodings());
    }

    /**
     * Test for Encoding::kanjiStrConv
     */
    public function testKanjiStrConv(): void
    {
        self::assertSame(
            'test',
            Encoding::kanjiStrConv('test', '', ''),
        );

        self::assertSame(
            'test è',
            Encoding::kanjiStrConv('test è', '', ''),
        );

        self::assertSame(
            mb_convert_encoding('test è', 'ASCII', 'SJIS'),
            Encoding::kanjiStrConv('test è', 'ASCII', ''),
        );

        self::assertSame(
            mb_convert_kana('全角', 'KV', 'SJIS'),
            Encoding::kanjiStrConv('全角', '', 'kana'),
        );
    }

    /**
     * Test for Encoding::kanjiFileConv
     */
    public function testFileConv(): void
    {
        $fileStr = '教育漢字常用漢字';
        $filename = 'test.kanji';
        self::assertNotFalse(file_put_contents($filename, $fileStr));

        $result = Encoding::kanjiFileConv($filename, 'JIS', 'kana');

        $string = file_get_contents($result);
        Encoding::kanjiChangeOrder();
        $expected = Encoding::kanjiStrConv($fileStr, 'JIS', 'kana');
        Encoding::kanjiChangeOrder();
        self::assertSame($string, $expected);
        unlink($result);
    }

    /**
     * Test for Encoding::kanjiEncodingForm
     */
    public function testEncodingForm(): void
    {
        $actual = Encoding::kanjiEncodingForm();
        self::assertStringContainsString('<input type="radio" name="knjenc"', $actual);
        self::assertStringContainsString('type="radio" name="knjenc"', $actual);
        self::assertStringContainsString('<input type="radio" name="knjenc" value="EUC-JP" id="kj-euc">', $actual);
        self::assertStringContainsString('<input type="radio" name="knjenc" value="SJIS" id="kj-sjis">', $actual);
        self::assertStringContainsString('<input type="checkbox" name="xkana" value="kana" id="kj-kana">', $actual);
    }

    public function testListEncodings(): void
    {
        Config::getInstance()->set('AvailableCharsets', ['utf-8']);
        $result = Encoding::listEncodings();
        self::assertContains('utf-8', $result);
    }

    #[RequiresPhpExtension('iconv')]
    public function testListEncodingsSkipsCharsetsUnknownToIconv(): void
    {
        Encoding::setEngine(Encoding::ENGINE_ICONV);
        $config = Config::$instance = new Config();
        $config->set('AvailableCharsets', ['utf-8', 'x-user-defined', 'iso-8859-12', 'iso-8859-1']);

        self::assertSame(['utf-8', 'iso-8859-1'], Encoding::listEncodings());
    }

    #[RequiresPhpExtension('mbstring')]
    public function testListEncodingsKeepsUppercaseMbCharsets(): void
    {
        Encoding::setEngine(Encoding::ENGINE_MBSTRING);
        $config = Config::$instance = new Config();
        $config->set('AvailableCharsets', [
            'utf-8',
            'SJIS',
            'SJIS-win',
            'gb2312',
            'BIG_FIVE',
            'ISO-2022-CN-EXT',
            'not-an-encoding',
        ]);

        self::assertSame(['utf-8', 'SJIS', 'SJIS-win', 'gb2312'], Encoding::listEncodings());
    }

    public function testListEncodingsSkipsCharsetsUnknownToMbstring(): void
    {
        Encoding::setEngine(Encoding::ENGINE_MBSTRING);
        $config = Config::$instance = new Config();
        $config->set('AvailableCharsets', ['utf-8', 'x-user-defined', 'SJIS', 'SHIFT_JIS']);

        self::assertSame(['utf-8', 'SJIS', 'SHIFT_JIS'], Encoding::listEncodings());
    }

    #[RequiresPhpExtension('iconv')]
    public function testConvertStringFailure(): void
    {
        Encoding::setEngine(Encoding::ENGINE_ICONV);

        $this->expectException(EncodingConversionFailure::class);
        $this->expectExceptionMessage('The text could not be converted from utf-16 to utf-8.');

        // A single byte is not valid UTF-16
        Encoding::convertString('utf-16', 'utf-8', 'a');
    }

    public function testListEncodingsForIso2022CnExt(): void
    {
        // No engine, so that only the ISO-2022-CN-EXT filter removes character sets
        Encoding::setEngine(Encoding::ENGINE_NONE);
        Config::getInstance()->set('AvailableCharsets', [
            'utf-8',
            'ISO-2022-CN',
            'ISO2022CN',
            'ISO-2022-CN-EXT',
            'ISO2022CNEXT',
            ' iso-2022-cn-ext ',
            'ISO-2022-CN-EXT//TRANSLIT',
            ' I S O - 2 0 2 2 - C N - E X T ',
            ' I S O 2 0 2 2 C N E X T ',
            'IS%O-20(22-CN-E$XT',
        ]);

        self::assertSame(['utf-8', 'ISO-2022-CN', 'ISO2022CN'], Encoding::listEncodings());
    }
}
