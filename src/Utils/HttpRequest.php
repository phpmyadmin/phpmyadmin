<?php

declare(strict_types=1);

namespace PhpMyAdmin\Utils;

use Composer\CaBundle\CaBundle;
use PhpMyAdmin\Config;
use PhpMyAdmin\Http\RequestMethod;

use function base64_encode;
use function curl_exec;
use function curl_getinfo;
use function curl_init;
use function curl_setopt_array;
use function file_get_contents;
use function function_exists;
use function getenv;
use function ini_get;
use function is_array;
use function is_dir;
use function is_string;
use function parse_url;
use function preg_match;
use function stream_context_create;

use const CURL_IPRESOLVE_V4;
use const CURLINFO_HTTP_CODE;
use const CURLOPT_CAINFO;
use const CURLOPT_CAPATH;
use const CURLOPT_CONNECTTIMEOUT;
use const CURLOPT_CUSTOMREQUEST;
use const CURLOPT_FOLLOWLOCATION;
use const CURLOPT_HTTPHEADER;
use const CURLOPT_IPRESOLVE;
use const CURLOPT_POSTFIELDS;
use const CURLOPT_PROXY;
use const CURLOPT_PROXYUSERPWD;
use const CURLOPT_RETURNTRANSFER;
use const CURLOPT_SSL_VERIFYHOST;
use const CURLOPT_SSL_VERIFYPEER;
use const CURLOPT_TIMEOUT;
use const CURLOPT_USERAGENT;
use const PHP_SAPI;

/**
 * Handles HTTP requests
 */
class HttpRequest
{
    private string $proxyUrl;

    private string $proxyUser;

    private string $proxyPass;

    public function __construct()
    {
        $config = Config::getInstance();
        $this->proxyUrl = $config->settings['ProxyUrl'];
        $this->proxyUser = $config->settings['ProxyUser'];
        $this->proxyPass = $config->settings['ProxyPass'];
    }

    public static function setProxySettingsFromEnv(): void
    {
        $httpProxy = getenv('http_proxy');
        $urlInfo = parse_url((string) $httpProxy);
        if (PHP_SAPI !== 'cli' || ! is_array($urlInfo)) {
            return;
        }

        $config = Config::getInstance();
        $config->settings['ProxyUrl'] = ($urlInfo['host'] ?? '')
            . (isset($urlInfo['port']) ? ':' . $urlInfo['port'] : '');
        $config->settings['ProxyUser'] = $urlInfo['user'] ?? '';
        $config->settings['ProxyPass'] = $urlInfo['pass'] ?? '';
    }

    /**
     * Creates HTTP request using curl
     *
     * @param string|bool $response         HTTP response
     * @param int         $httpStatus       HTTP response status code
     * @param bool        $returnOnlyStatus If set to true, the method would only return response status
     */
    private function response(
        string|bool $response,
        int|null $httpStatus,
        bool $returnOnlyStatus,
    ): string|bool|null {
        if ($httpStatus === 404) {
            return false;
        }

        if ($httpStatus !== 200) {
            return null;
        }

        if ($returnOnlyStatus) {
            return true;
        }

        return $response;
    }

    /**
     * Creates HTTP request using curl
     *
     * @param string        $url              Url to send the request
     * @param RequestMethod $method           HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param bool          $returnOnlyStatus If set to true, the method would only return response status
     * @param string|null   $content          Content to be sent with HTTP request
     * @param string        $header           Header to be set for the HTTP request
     */
    private function curl(
        string $url,
        RequestMethod $method,
        bool $returnOnlyStatus = false,
        string|null $content = null,
        string $header = '',
    ): string|bool|null {
        $curlHandle = curl_init($url);
        if ($curlHandle === false) {
            return null;
        }

        if (! curl_setopt_array($curlHandle, $this->getCurlOptions($method, $content, $header))) {
            return null;
        }

        $response = @curl_exec($curlHandle);
        if ($response === false) {
            return null;
        }

        $httpStatus = curl_getinfo($curlHandle, CURLINFO_HTTP_CODE);

        return $this->response($response, $httpStatus, $returnOnlyStatus);
    }

    /**
     * Returns the options of the curl request
     *
     * @param RequestMethod $method  HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param string|null   $content Content to be sent with HTTP request
     * @param string        $header  Header to be set for the HTTP request
     *
     * @return array<int, mixed>
     */
    private function getCurlOptions(RequestMethod $method, string|null $content, string $header): array
    {
        $caPathOrFile = CaBundle::getSystemCaRootBundlePath();
        $options = [
            CURLOPT_USERAGENT => 'phpMyAdmin',
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            is_dir($caPathOrFile) ? CURLOPT_CAPATH : CURLOPT_CAINFO => $caPathOrFile,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 10,
        ];

        if ($this->proxyUrl !== '') {
            $options[CURLOPT_PROXY] = $this->proxyUrl;
            if ($this->proxyUser !== '') {
                $options[CURLOPT_PROXYUSERPWD] = $this->proxyUser . ':' . $this->proxyPass;
            }
        }

        if ($method !== RequestMethod::Get) {
            $options[CURLOPT_CUSTOMREQUEST] = $method->value;
        }

        if ($header !== '') {
            $options[CURLOPT_HTTPHEADER] = [$header];
        }

        if ($method === RequestMethod::Post) {
            $options[CURLOPT_POSTFIELDS] = $content;
        }

        return $options;
    }

    /**
     * Returns the stream context options of the file_get_contents request
     *
     * @param RequestMethod $method  HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param string|null   $content Content to be sent with HTTP request
     * @param string        $header  Header to be set for the HTTP request
     *
     * @return array<string, array<string, mixed>>
     */
    private function getStreamContextOptions(RequestMethod $method, string|null $content, string $header): array
    {
        $headers = ['Accept: */*'];
        if ($header !== '') {
            $headers[] = $header;
        }

        $http = [
            'method' => $method->value,
            'request_fulluri' => true,
            'timeout' => 10,
            'user_agent' => 'phpMyAdmin',
        ];

        if ($method === RequestMethod::Post) {
            $http['content'] = $content;
        }

        if ($this->proxyUrl !== '') {
            $http['proxy'] = $this->proxyUrl;
            if ($this->proxyUser !== '') {
                $headers[] = 'Proxy-Authorization: Basic '
                    . base64_encode($this->proxyUser . ':' . $this->proxyPass);
            }
        }

        $http['header'] = $headers;

        $caPathOrFile = CaBundle::getSystemCaRootBundlePath();

        return [
            'http' => $http,
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                is_dir($caPathOrFile) ? 'capath' : 'cafile' => $caPathOrFile,
            ],
        ];
    }

    /**
     * Returns the status code of the response, or null when there was no response
     *
     * @param array<mixed> $responseHeaders Headers as set by the HTTP stream wrapper
     */
    private function getStatusCode(array $responseHeaders): int|null
    {
        $statusLine = $responseHeaders[0] ?? '';
        if (! is_string($statusLine) || preg_match('#^HTTP/[0-9.]+\s+([0-9]+)#', $statusLine, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * Creates HTTP request using file_get_contents
     *
     * @param string        $url              Url to send the request
     * @param RequestMethod $method           HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param bool          $returnOnlyStatus If set to true, the method would only return response status
     * @param string|null   $content          Content to be sent with HTTP request
     * @param string        $header           Header to be set for the HTTP request
     */
    private function fopen(
        string $url,
        RequestMethod $method,
        bool $returnOnlyStatus = false,
        string|null $content = null,
        string $header = '',
    ): string|bool|null {
        $context = stream_context_create($this->getStreamContextOptions($method, $content, $header));
        $response = @file_get_contents($url, false, $context);

        if (function_exists('http_get_last_response_headers')) {
            // phpcs:ignore SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly.ReferenceViaFullyQualifiedName
            $http_response_header = \http_get_last_response_headers();
        }

        $headers = is_array($http_response_header) ? $http_response_header : [];

        return $this->response($response, $this->getStatusCode($headers), $returnOnlyStatus);
    }

    /**
     * Creates HTTP request
     *
     * @param string        $url              Url to send the request
     * @param RequestMethod $method           HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param bool          $returnOnlyStatus If set to true, the method would only return response status
     * @param string|null   $content          Content to be sent with HTTP request
     * @param string        $header           Header to be set for the HTTP request
     */
    public function create(
        string $url,
        RequestMethod $method,
        bool $returnOnlyStatus = false,
        string|null $content = null,
        string $header = '',
    ): string|bool|null {
        if (function_exists('curl_init') && function_exists('curl_exec')) {
            return $this->curl($url, $method, $returnOnlyStatus, $content, $header);
        }

        if (ini_get('allow_url_fopen')) {
            return $this->fopen($url, $method, $returnOnlyStatus, $content, $header);
        }

        return null;
    }
}
