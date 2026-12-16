<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Utils;

use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Utils\HttpRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

use function basename;
use function curl_version;
use function dirname;
use function ini_get;
use function ini_set;
use function restore_error_handler;
use function set_error_handler;
use function stripos;
use function sys_get_temp_dir;

use const CURLOPT_CAINFO;
use const CURLOPT_CAPATH;
use const DIRECTORY_SEPARATOR;
use const PATH_SEPARATOR;
use const PHP_BINARY;

/**
 * @covers \PhpMyAdmin\Utils\HttpRequest
 * @medium
 */
#[CoversClass(HttpRequest::class)]
#[Medium]
class HttpRequestTest extends AbstractTestCase
{
    /** @var HttpRequest */
    private $httpRequest;

    /** @var list<string> */
    private $warnings = [];

    protected function setUp(): void
    {
        parent::setUp();
        parent::setProxySettings();
        $this->httpRequest = new HttpRequest();
    }

    /**
     * Skip test if CURL extension does not support SSL flags
     */
    private function checkCurlSslFlagsSupport(): void
    {
        $curl = curl_version();
        /*
         * Some SSL engines in CURL do not support CURLOPT_CAPATH
         * and CURLOPT_CAINFO flags, see
         * https://curl.haxx.se/docs/ssl-compared.html
         */
        if (
            $curl !== false && stripos($curl['ssl_version'], 'WinSSL') === false
            && stripos($curl['ssl_version'], 'SecureTransport') === false
        ) {
            return;
        }

        $this->markTestSkipped('Not supported in CURL SSL backend: ' . ($curl !== false ? $curl['ssl_version'] : '?'));
    }

    /**
     * Test for http request using Curl
     *
     * @param string           $url                url
     * @param string           $method             method
     * @param bool             $return_only_status return only status
     * @param bool|string|null $expected           expected result
     *
     * @dataProvider httpRequests
     * @group network
     * @requires extension curl
     */
    #[DataProvider('httpRequests')]
    #[RequiresPhpExtension('curl')]
    #[Group('network')]
    public function testCurl(string $url, string $method, bool $return_only_status, $expected): void
    {
        $result = $this->callFunction(
            $this->httpRequest,
            HttpRequest::class,
            'curl',
            [$url, $method, $return_only_status]
        );
        $this->validateHttp($result, $expected);
    }

    /**
     * Test for http request using Curl with CURLOPT_CAPATH
     *
     * @param string $url                url
     * @param string $method             method
     * @param bool   $return_only_status return only status
     * @param bool   $expected           expected result
     *
     * @dataProvider httpRequests
     * @group network
     * @requires extension curl
     */
    #[DataProvider('httpRequests')]
    #[RequiresPhpExtension('curl')]
    #[Group('network')]
    public function testCurlCAPath(string $url, string $method, bool $return_only_status, $expected): void
    {
        $this->checkCurlSslFlagsSupport();
        $result = $this->callFunction($this->httpRequest, HttpRequest::class, 'curl', [
            $url,
            $method,
            $return_only_status,
            null,
            '',
            CURLOPT_CAPATH,
        ]);
        $this->validateHttp($result, $expected);
    }

    /**
     * Test for http request using Curl with CURLOPT_CAINFO
     *
     * @param string           $url                url
     * @param string           $method             method
     * @param bool             $return_only_status return only status
     * @param bool|string|null $expected           expected result
     *
     * @dataProvider httpRequests
     * @group network
     * @requires extension curl
     */
    #[DataProvider('httpRequests')]
    #[RequiresPhpExtension('curl')]
    #[Group('network')]
    public function testCurlCAInfo(string $url, string $method, bool $return_only_status, $expected): void
    {
        $this->checkCurlSslFlagsSupport();
        $result = $this->callFunction($this->httpRequest, HttpRequest::class, 'curl', [
            $url,
            $method,
            $return_only_status,
            null,
            '',
            CURLOPT_CAINFO,
        ]);
        $this->validateHttp($result, $expected);
    }

    /**
     * Test for http request using fopen
     *
     * @param string           $url                url
     * @param string           $method             method
     * @param bool             $return_only_status return only status
     * @param bool|string|null $expected           expected result
     *
     * @dataProvider httpRequests
     * @group network
     */
    #[DataProvider('httpRequests')]
    #[Group('network')]
    public function testFopen(string $url, string $method, bool $return_only_status, $expected): void
    {
        if (! ini_get('allow_url_fopen')) {
            $this->markTestSkipped('Configuration directive allow_url_fopen is not enabled.');
        }

        $result = $this->callFunction(
            $this->httpRequest,
            HttpRequest::class,
            'fopen',
            [$url, $method, $return_only_status]
        );
        $this->validateHttp($result, $expected);
    }

    /**
     * Test for http request using generic interface
     *
     * @param string           $url                url
     * @param string           $method             method
     * @param bool             $return_only_status return only status
     * @param bool|string|null $expected           expected result
     *
     * @dataProvider httpRequests
     * @group network
     * @requires extension curl
     */
    #[DataProvider('httpRequests')]
    #[RequiresPhpExtension('curl')]
    #[Group('network')]
    public function testCreate(string $url, string $method, bool $return_only_status, $expected): void
    {
        if (! ini_get('allow_url_fopen')) {
            $this->markTestSkipped('Configuration directive allow_url_fopen is not enabled.');
        }

        $result = $this->httpRequest->create($url, $method, $return_only_status);
        $this->validateHttp($result, $expected);
    }

    /**
     * Test CA bundle configuration without open_basedir restrictions.
     */
    public function testCaInfoWithoutOpenBasedir(): void
    {
        if (ini_get('open_basedir') !== '') {
            self::markTestSkipped('Configuration directive open_basedir is enabled.');
        }

        self::assertSame(
            ['cafile' => __FILE__],
            $this->callFunction($this->httpRequest, HttpRequest::class, 'getCaInfo', [__FILE__])
        );
        self::assertSame(
            ['capath' => __DIR__],
            $this->callFunction($this->httpRequest, HttpRequest::class, 'getCaInfo', [__DIR__])
        );
    }

    /**
     * Test CA bundle configuration inside open_basedir restrictions.
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testCaInfoInsideOpenBasedir(): void
    {
        $openBasedir = sys_get_temp_dir() . PATH_SEPARATOR . dirname(__DIR__, 3);
        self::assertNotFalse(ini_set('open_basedir', $openBasedir));

        self::assertSame(
            ['cafile' => __FILE__],
            $this->callFunction($this->httpRequest, HttpRequest::class, 'getCaInfo', [__FILE__])
        );
        self::assertSame(
            ['capath' => __DIR__],
            $this->callFunction($this->httpRequest, HttpRequest::class, 'getCaInfo', [__DIR__])
        );
    }

    /**
     * Test that an inaccessible CA bundle falls back to the system default.
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testInaccessibleCaBundleFallsBackToSystemDefault(): void
    {
        $openBasedir = sys_get_temp_dir() . PATH_SEPARATOR . dirname(__DIR__, 3);
        self::assertNotFalse(ini_set('open_basedir', $openBasedir));
        $binaryDir = dirname(PHP_BINARY);
        $caPathOrFile = $binaryDir . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR
            . basename($binaryDir) . DIRECTORY_SEPARATOR . basename(PHP_BINARY);

        set_error_handler(function (int $_errno, string $errstr): bool {
            $this->warnings[] = $errstr;

            return true;
        });

        $caInfo = $this->callFunction($this->httpRequest, HttpRequest::class, 'getCaInfo', [$caPathOrFile]);
        restore_error_handler();

        self::assertSame([], $this->warnings);
        self::assertSame([], $caInfo);
    }

    /**
     * Method to check http test results
     *
     * @param mixed $result   Result of HTTP request
     * @param mixed $expected Expected match
     */
    private function validateHttp($result, $expected): void
    {
        if ($expected === true) {
            self::assertTrue($result);
        } elseif ($expected === false) {
            self::assertFalse($result);
        } elseif ($expected === null) {
            self::assertNull($result);
        } else {
            self::assertNotNull($result, 'The request maybe has failed');
            self::assertStringContainsString($expected, $result);
        }
    }

    /**
     * Data provider for HTTP tests
     */
    public static function httpRequests(): array
    {
        return [
            [
                'https://www.phpmyadmin.net/test/data',
                'GET',
                true,
                true,
            ],
            [
                'https://www.phpmyadmin.net/test/data',
                'POST',
                true,
                null,
            ],
            [
                'https://nonexisting.phpmyadmin.net/test/data',
                'GET',
                true,
                null,
            ],
            [
                'https://www.phpmyadmin.net/test/data',
                'GET',
                false,
                'TEST DATA',
            ],
            [
                'https://www.phpmyadmin.net/test/nothing',
                'GET',
                true,
                false,
            ],
        ];
    }
}
