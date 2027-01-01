<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Utils;

use Composer\CaBundle\CaBundle;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Utils\HttpRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

use function basename;
use function dirname;
use function ini_get;
use function ini_set;
use function is_dir;
use function restore_error_handler;
use function set_error_handler;
use function sys_get_temp_dir;

use const CURLOPT_CAINFO;
use const CURLOPT_CAPATH;
use const CURLOPT_CUSTOMREQUEST;
use const CURLOPT_HTTPHEADER;
use const CURLOPT_POSTFIELDS;
use const CURLOPT_PROXY;
use const CURLOPT_PROXYUSERPWD;
use const CURLOPT_SSL_VERIFYHOST;
use const CURLOPT_SSL_VERIFYPEER;
use const DIRECTORY_SEPARATOR;
use const PATH_SEPARATOR;
use const PHP_BINARY;

/**
 * No test sends a request: they check what is given to curl and to the HTTP stream wrapper,
 * and how the answer is read.
 *
 * @covers \PhpMyAdmin\Utils\HttpRequest
 */
#[CoversClass(HttpRequest::class)]
class HttpRequestTest extends AbstractTestCase
{
    /** @var list<string> */
    private $warnings = [];

    /**
     * @requires extension curl
     */
    #[RequiresPhpExtension('curl')]
    public function testCurlOptionsForGet(): void
    {
        $options = $this->getOptions('getCurlOptions', 'GET', null, '');

        self::assertArrayNotHasKey(CURLOPT_CUSTOMREQUEST, $options);
        self::assertArrayNotHasKey(CURLOPT_POSTFIELDS, $options);
        self::assertArrayNotHasKey(CURLOPT_HTTPHEADER, $options);
        self::assertArrayNotHasKey(CURLOPT_PROXY, $options);
        self::assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
        self::assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);
        $caPathOrFile = CaBundle::getSystemCaRootBundlePath();
        self::assertSame($caPathOrFile, $options[is_dir($caPathOrFile) ? CURLOPT_CAPATH : CURLOPT_CAINFO]);
    }

    /**
     * @requires extension curl
     */
    #[RequiresPhpExtension('curl')]
    public function testCurlOptionsForPostThroughProxy(): void
    {
        $this->setProxy();
        $options = $this->getOptions('getCurlOptions', 'POST', '{"a":1}', 'Content-Type: application/json');

        self::assertSame('POST', $options[CURLOPT_CUSTOMREQUEST]);
        self::assertSame('{"a":1}', $options[CURLOPT_POSTFIELDS]);
        self::assertSame(['Content-Type: application/json'], $options[CURLOPT_HTTPHEADER]);
        self::assertSame('proxy.example.com:3128', $options[CURLOPT_PROXY]);
        self::assertSame('user:pass', $options[CURLOPT_PROXYUSERPWD]);
    }

    /**
     * @requires extension curl
     */
    #[RequiresPhpExtension('curl')]
    public function testCurlOptionsForCustomMethodThroughProxyWithoutCredentials(): void
    {
        $this->setProxy(false);
        $options = $this->getOptions('getCurlOptions', 'PUT', 'data', '');

        self::assertSame('PUT', $options[CURLOPT_CUSTOMREQUEST]);
        self::assertArrayNotHasKey(CURLOPT_POSTFIELDS, $options);
        self::assertArrayNotHasKey(CURLOPT_HTTPHEADER, $options);
        self::assertSame('proxy.example.com:3128', $options[CURLOPT_PROXY]);
        self::assertArrayNotHasKey(CURLOPT_PROXYUSERPWD, $options);
    }

    public function testStreamContextOptionsForGet(): void
    {
        $options = $this->getOptions('getStreamContextOptions', 'GET', null, '');

        self::assertSame('GET', $options['http']['method']);
        self::assertSame(['Accept: */*'], $options['http']['header']);
        self::assertArrayNotHasKey('content', $options['http']);
        self::assertArrayNotHasKey('proxy', $options['http']);
        self::assertTrue($options['ssl']['verify_peer']);
        self::assertTrue($options['ssl']['verify_peer_name']);
        $caPathOrFile = CaBundle::getSystemCaRootBundlePath();
        self::assertSame($caPathOrFile, $options['ssl'][is_dir($caPathOrFile) ? 'capath' : 'cafile']);
    }

    /**
     * The proxy settings must not replace the rest of the request.
     */
    public function testStreamContextOptionsForPostThroughProxy(): void
    {
        $this->setProxy();
        $options = $this->getOptions('getStreamContextOptions', 'POST', '{"a":1}', 'Content-Type: application/json');

        self::assertSame('POST', $options['http']['method']);
        self::assertSame('{"a":1}', $options['http']['content']);
        self::assertSame(10, $options['http']['timeout']);
        self::assertSame('proxy.example.com:3128', $options['http']['proxy']);
        self::assertSame([
            'Accept: */*',
            'Content-Type: application/json',
            'Proxy-Authorization: Basic dXNlcjpwYXNz',
        ], $options['http']['header']);
    }

    public function testStreamContextOptionsForCustomMethodThroughProxyWithoutCredentials(): void
    {
        $this->setProxy(false);
        $options = $this->getOptions('getStreamContextOptions', 'PUT', 'data', '');

        self::assertSame(
            [
                'method' => 'PUT',
                'request_fulluri' => true,
                'timeout' => 10,
                'user_agent' => 'phpMyAdmin',
                'proxy' => 'proxy.example.com:3128',
                'header' => ['Accept: */*'],
            ],
            $options['http']
        );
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
            $this->callFunction(new HttpRequest(), HttpRequest::class, 'getCaInfo', [__FILE__])
        );
        self::assertSame(
            ['capath' => __DIR__],
            $this->callFunction(new HttpRequest(), HttpRequest::class, 'getCaInfo', [__DIR__])
        );
    }

    /**
     * Test CA bundle configuration inside open_basedir restrictions.
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testCaInfoInsideOpenBasedir(): void
    {
        $openBasedir = sys_get_temp_dir() . PATH_SEPARATOR . dirname(__DIR__, 3);
        self::assertNotFalse(ini_set('open_basedir', $openBasedir));

        self::assertSame(
            ['cafile' => __FILE__],
            $this->callFunction(new HttpRequest(), HttpRequest::class, 'getCaInfo', [__FILE__])
        );
        self::assertSame(
            ['capath' => __DIR__],
            $this->callFunction(new HttpRequest(), HttpRequest::class, 'getCaInfo', [__DIR__])
        );
    }

    /**
     * Test that an inaccessible CA bundle falls back to the system default.
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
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

        $caInfo = $this->callFunction(new HttpRequest(), HttpRequest::class, 'getCaInfo', [$caPathOrFile]);
        restore_error_handler();

        self::assertSame([], $this->warnings);
        self::assertSame([], $caInfo);
    }

    /**
     * @param string[] $headers
     *
     * @dataProvider providerForTestGetStatusCode
     */
    #[DataProvider('providerForTestGetStatusCode')]
    public function testGetStatusCode(array $headers, ?int $expected): void
    {
        self::assertSame(
            $expected,
            $this->callFunction(new HttpRequest(), HttpRequest::class, 'getStatusCode', [$headers])
        );
    }

    /**
     * @return array<string, array{string[], int|null}>
     */
    public static function providerForTestGetStatusCode(): array
    {
        return [
            'HTTP/1.1' => [['HTTP/1.1 200 OK', 'Content-Length: 404'], 200],
            'HTTP/2 without reason' => [['HTTP/2 404'], 404],
            'no response' => [[], null],
            'not a status line' => [['Content-Length: 200'], null],
        ];
    }

    /**
     * @param string|false     $body
     * @param string|bool|null $expected
     *
     * @dataProvider providerForTestResponse
     */
    #[DataProvider('providerForTestResponse')]
    public function testResponse($body, ?int $status, bool $returnOnlyStatus, $expected): void
    {
        self::assertSame(
            $expected,
            $this->callFunction(
                new HttpRequest(),
                HttpRequest::class,
                'response',
                [$body, $status, $returnOnlyStatus]
            )
        );
    }

    /**
     * @return array<string, array{string|false, int|null, bool, string|bool|null}>
     */
    public static function providerForTestResponse(): array
    {
        return [
            'found' => ['TEST DATA', 200, false, 'TEST DATA'],
            'found, status only' => ['TEST DATA', 200, true, true],
            'not found' => ['Not Found', 404, false, false],
            'not found, status only' => ['Not Found', 404, true, false],
            'refused' => ['Forbidden', 403, true, null],
            'server error' => ['Error', 500, false, null],
            'no response' => [false, null, false, null],
        ];
    }

    private function setProxy(bool $withCredentials = true): void
    {
        $GLOBALS['cfg']['ProxyUrl'] = 'proxy.example.com:3128';
        $GLOBALS['cfg']['ProxyUser'] = $withCredentials ? 'user' : '';
        $GLOBALS['cfg']['ProxyPass'] = $withCredentials ? 'pass' : '';
    }

    private function getOptions(string $function, string $method, ?string $content, string $header): array
    {
        return $this->callFunction(
            new HttpRequest(),
            HttpRequest::class,
            $function,
            [$method, $content, $header]
        );
    }
}
