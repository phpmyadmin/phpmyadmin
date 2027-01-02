<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Utils;

use Composer\CaBundle\CaBundle;
use PhpMyAdmin\Dbal\DatabaseInterface;
use PhpMyAdmin\Http\RequestMethod;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Utils\HttpRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use ReflectionMethod;

use function ini_get;
use function is_dir;
use function putenv;

use const CURLOPT_CAINFO;
use const CURLOPT_CAPATH;
use const CURLOPT_CUSTOMREQUEST;
use const CURLOPT_HTTPHEADER;
use const CURLOPT_POSTFIELDS;
use const CURLOPT_PROXY;
use const CURLOPT_PROXYUSERPWD;
use const CURLOPT_SSL_VERIFYHOST;
use const CURLOPT_SSL_VERIFYPEER;

#[CoversClass(HttpRequest::class)]
#[Medium]
class HttpRequestTest extends AbstractTestCase
{
    private HttpRequest $httpRequest;

    protected function setUp(): void
    {
        parent::setUp();

        HttpRequest::setProxySettingsFromEnv();

        DatabaseInterface::$instance = $this->createDatabaseInterface();
        $this->httpRequest = new HttpRequest();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        putenv('http_proxy');
    }

    /**
     * Test for http request using Curl
     *
     * @param string           $url              url
     * @param RequestMethod    $method           method
     * @param bool             $returnOnlyStatus return only status
     * @param bool|string|null $expected         expected result
     */
    #[DataProvider('httpRequests')]
    #[Group('network')]
    #[RequiresPhpExtension('curl')]
    public function testCurl(
        string $url,
        RequestMethod $method,
        bool $returnOnlyStatus,
        bool|string|null $expected,
    ): void {
        $result = (new ReflectionMethod(HttpRequest::class, 'curl'))
            ->invokeArgs($this->httpRequest, [$url, $method, $returnOnlyStatus]);
        $this->validateHttp($result, $expected);
    }

    /**
     * Test for http request using fopen
     *
     * @param string           $url              url
     * @param RequestMethod    $method           method
     * @param bool             $returnOnlyStatus return only status
     * @param bool|string|null $expected         expected result
     */
    #[DataProvider('httpRequests')]
    #[Group('network')]
    public function testFopen(
        string $url,
        RequestMethod $method,
        bool $returnOnlyStatus,
        bool|string|null $expected,
    ): void {
        if (! ini_get('allow_url_fopen')) {
            self::markTestSkipped('Configuration directive allow_url_fopen is not enabled.');
        }

        $result = (new ReflectionMethod(HttpRequest::class, 'fopen'))
            ->invokeArgs($this->httpRequest, [$url, $method, $returnOnlyStatus]);
        $this->validateHttp($result, $expected);
    }

    /**
     * Test for http request using generic interface
     *
     * @param string           $url              url
     * @param RequestMethod    $method           method
     * @param bool             $returnOnlyStatus return only status
     * @param bool|string|null $expected         expected result
     */
    #[DataProvider('httpRequests')]
    #[Group('network')]
    #[RequiresPhpExtension('curl')]
    public function testCreate(
        string $url,
        RequestMethod $method,
        bool $returnOnlyStatus,
        bool|string|null $expected,
    ): void {
        if (! ini_get('allow_url_fopen')) {
            self::markTestSkipped('Configuration directive allow_url_fopen is not enabled.');
        }

        $result = $this->httpRequest->create($url, $method, $returnOnlyStatus);
        $this->validateHttp($result, $expected);
    }

    private function validateHttp(string|bool|null $result, string|bool|null $expected): void
    {
        if ($expected === true) {
            self::assertTrue($result);
        } elseif ($expected === false) {
            self::assertFalse($result);
        } elseif ($expected === null) {
            self::assertNull($result);
        } else {
            self::assertIsString($result, 'The request maybe has failed');
            self::assertStringContainsString($expected, $result);
        }
    }

    /**
     * Data provider for HTTP tests
     *
     * @return list<array{string, RequestMethod, bool, bool|string|null}>
     */
    public static function httpRequests(): array
    {
        return [
            ['https://www.phpmyadmin.net/test/data', RequestMethod::Get, true, true],
            ['https://www.phpmyadmin.net/test/data', RequestMethod::Post, true, null],
            ['https://nonexisting.phpmyadmin.net/test/data', RequestMethod::Get, true, null],
            ['https://www.phpmyadmin.net/test/data', RequestMethod::Get, false, 'TEST DATA'],
            ['https://www.phpmyadmin.net/test/nothing', RequestMethod::Get, true, false],
        ];
    }

    #[RequiresPhpExtension('curl')]
    public function testCurlOptionsForGet(): void
    {
        $options = $this->getCurlOptions(RequestMethod::Get, null, '');

        self::assertArrayNotHasKey(CURLOPT_CUSTOMREQUEST, $options);
        self::assertArrayNotHasKey(CURLOPT_POSTFIELDS, $options);
        self::assertArrayNotHasKey(CURLOPT_HTTPHEADER, $options);
        self::assertArrayNotHasKey(CURLOPT_PROXY, $options);
        self::assertTrue($options[CURLOPT_SSL_VERIFYPEER]);
        self::assertSame(2, $options[CURLOPT_SSL_VERIFYHOST]);
        $caPathOrFile = CaBundle::getSystemCaRootBundlePath();
        self::assertSame($caPathOrFile, $options[is_dir($caPathOrFile) ? CURLOPT_CAPATH : CURLOPT_CAINFO]);
    }

    #[RequiresPhpExtension('curl')]
    public function testCurlOptionsForPostThroughProxy(): void
    {
        $this->setProxy();
        $options = $this->getCurlOptions(RequestMethod::Post, '{"a":1}', 'Content-Type: application/json');

        self::assertSame('POST', $options[CURLOPT_CUSTOMREQUEST]);
        self::assertSame('{"a":1}', $options[CURLOPT_POSTFIELDS]);
        self::assertSame(['Content-Type: application/json'], $options[CURLOPT_HTTPHEADER]);
        self::assertSame('proxy.example.com:3128', $options[CURLOPT_PROXY]);
        self::assertSame('user:pass', $options[CURLOPT_PROXYUSERPWD]);
    }

    #[RequiresPhpExtension('curl')]
    public function testCurlOptionsForPostThroughProxyWithoutCredentials(): void
    {
        $this->setProxy(false);
        $options = $this->getCurlOptions(RequestMethod::Post, 'data', '');

        self::assertSame('POST', $options[CURLOPT_CUSTOMREQUEST]);
        self::assertSame('data', $options[CURLOPT_POSTFIELDS]);
        self::assertArrayNotHasKey(CURLOPT_HTTPHEADER, $options);
        self::assertSame('proxy.example.com:3128', $options[CURLOPT_PROXY]);
        self::assertArrayNotHasKey(CURLOPT_PROXYUSERPWD, $options);
    }

    public function testStreamContextOptionsForGet(): void
    {
        $options = $this->getStreamContextOptions(RequestMethod::Get, null, '');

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
        $options = $this->getStreamContextOptions(RequestMethod::Post, '{"a":1}', 'Content-Type: application/json');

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

    public function testStreamContextOptionsForPostThroughProxyWithoutCredentials(): void
    {
        $this->setProxy(false);
        $options = $this->getStreamContextOptions(RequestMethod::Post, 'data', '');

        self::assertSame(
            [
                'method' => 'POST',
                'request_fulluri' => true,
                'timeout' => 10,
                'user_agent' => 'phpMyAdmin',
                'content' => 'data',
                'proxy' => 'proxy.example.com:3128',
                'header' => ['Accept: */*'],
            ],
            $options['http'],
        );
    }

    /** @param list<string> $headers */
    #[DataProvider('providerForTestGetStatusCode')]
    public function testGetStatusCode(array $headers, int|null $expected): void
    {
        self::assertSame(
            $expected,
            (new ReflectionMethod(HttpRequest::class, 'getStatusCode'))->invoke($this->httpRequest, $headers),
        );
    }

    /** @return array<string, array{list<string>, int|null}> */
    public static function providerForTestGetStatusCode(): array
    {
        return [
            'HTTP/1.1' => [['HTTP/1.1 200 OK', 'Content-Length: 404'], 200],
            'HTTP/2 without reason' => [['HTTP/2 404'], 404],
            'no response' => [[], null],
            'not a status line' => [['Content-Length: 200'], null],
            'empty status line' => [[''], null],
        ];
    }

    #[DataProvider('providerForTestResponse')]
    public function testResponse(
        string|false $body,
        int|null $status,
        bool $returnOnlyStatus,
        string|bool|null $expected,
    ): void {
        self::assertSame(
            $expected,
            (new ReflectionMethod(HttpRequest::class, 'response'))->invoke(
                $this->httpRequest,
                $body,
                $status,
                $returnOnlyStatus,
            ),
        );
    }

    /** @return array<string, array{string|false, int|null, bool, string|bool|null}> */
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
        putenv('http_proxy=http://' . ($withCredentials ? 'user:pass@' : '') . 'proxy.example.com:3128');
        HttpRequest::setProxySettingsFromEnv();
        $this->httpRequest = new HttpRequest();
    }

    /** @return array<mixed, mixed> */
    private function getCurlOptions(RequestMethod $method, string|null $content, string $header): array
    {
        $options = (new ReflectionMethod(HttpRequest::class, 'getCurlOptions'))->invoke(
            $this->httpRequest,
            $method,
            $content,
            $header,
        );

        self::assertIsArray($options);

        return $options;
    }

    /** @return array{http: array<mixed, mixed>, ssl: array<mixed, mixed>} */
    private function getStreamContextOptions(RequestMethod $method, string|null $content, string $header): array
    {
        $options = (new ReflectionMethod(HttpRequest::class, 'getStreamContextOptions'))->invoke(
            $this->httpRequest,
            $method,
            $content,
            $header,
        );

        self::assertIsArray($options);
        self::assertIsArray($options['http']);
        self::assertIsArray($options['ssl']);

        return ['http' => $options['http'], 'ssl' => $options['ssl']];
    }
}
