<?php

declare(strict_types=1);

namespace PhpMyAdmin\Utils;

use Composer\CaBundle\CaBundle;

use function base64_encode;
use function curl_exec;
use function curl_getinfo;
use function curl_init;
use function curl_setopt_array;
use function explode;
use function file_get_contents;
use function function_exists;
use function getenv;
use function ini_get;
use function is_array;
use function is_dir;
use function is_file;
use function parse_url;
use function preg_match;
use function rtrim;
use function str_replace;
use function stream_context_create;
use function stream_resolve_include_path;
use function strpos;
use function strtolower;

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
use const DIRECTORY_SEPARATOR;
use const PATH_SEPARATOR;
use const PHP_SAPI;

/**
 * Handles HTTP requests
 */
class HttpRequest
{
    /** @var string */
    private $proxyUrl;

    /** @var string */
    private $proxyUser;

    /** @var string */
    private $proxyPass;

    public function __construct()
    {
        global $cfg;

        $this->proxyUrl = $cfg['ProxyUrl'];
        $this->proxyUser = $cfg['ProxyUser'];
        $this->proxyPass = $cfg['ProxyPass'];
    }

    public static function setProxySettingsFromEnv(): void
    {
        global $cfg;

        $httpProxy = getenv('http_proxy');
        $urlInfo = parse_url((string) $httpProxy);
        if (PHP_SAPI !== 'cli' || ! is_array($urlInfo)) {
            return;
        }

        $cfg['ProxyUrl'] = ($urlInfo['host'] ?? '')
            . (isset($urlInfo['port']) ? ':' . $urlInfo['port'] : '');
        $cfg['ProxyUser'] = $urlInfo['user'] ?? '';
        $cfg['ProxyPass'] = $urlInfo['pass'] ?? '';
    }

    /**
     * Converts an HTTP response to the return value of create()
     *
     * @param mixed    $response         HTTP response
     * @param int|null $httpStatus       HTTP response status code, null when there was no response
     * @param bool     $returnOnlyStatus If set to true, the method would only return response status
     *
     * @return string|bool|null
     */
    private function response(
        $response,
        $httpStatus,
        $returnOnlyStatus
    ) {
        if ($httpStatus == 404) {
            return false;
        }

        if ($httpStatus != 200) {
            return null;
        }

        if ($returnOnlyStatus) {
            return true;
        }

        return $response;
    }

    /**
     * Checks whether a path is accessible within open_basedir restrictions.
     *
     * @param string $path File or directory path
     */
    private function isPathWithinOpenBasedir(string $path): bool
    {
        $openBasedir = (string) ini_get('open_basedir');
        if ($openBasedir === '') {
            return true;
        }

        // Resolve the path without triggering open_basedir warnings.
        $resolvedPath = stream_resolve_include_path($path);
        if ($resolvedPath === false) {
            return false;
        }

        foreach (explode(PATH_SEPARATOR, $openBasedir) as $baseDir) {
            if ($baseDir === '') {
                continue;
            }

            $resolvedBaseDir = stream_resolve_include_path($baseDir);
            if ($resolvedBaseDir === false) {
                continue;
            }

            if ($this->isPathWithinDirectory($resolvedPath, $resolvedBaseDir)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks whether a path is equal to or inside a directory.
     *
     * @param string $path      File or directory path
     * @param string $directory Directory path
     */
    private function isPathWithinDirectory(string $path, string $directory): bool
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $path = str_replace('/', DIRECTORY_SEPARATOR, strtolower($path));
            $directory = str_replace('/', DIRECTORY_SEPARATOR, strtolower($directory));
        }

        $directory = rtrim($directory, DIRECTORY_SEPARATOR);
        if ($directory === '') {
            return true;
        }

        return $path === $directory || strpos($path, $directory . DIRECTORY_SEPARATOR) === 0;
    }

    /**
     * Returns the CA bundle configuration if it is accessible.
     *
     * @param string $caPathOrFile CA bundle file or directory path
     *
     * @return array{capath?: string, cafile?: string}
     */
    private function getCaInfo(string $caPathOrFile): array
    {
        if (! $this->isPathWithinOpenBasedir($caPathOrFile)) {
            return [];
        }

        if (is_dir($caPathOrFile)) {
            return ['capath' => $caPathOrFile];
        }

        if (is_file($caPathOrFile)) {
            return ['cafile' => $caPathOrFile];
        }

        return [];
    }

    /**
     * Returns the options of the curl request
     *
     * @param string $method  HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param mixed  $content Content to be sent with HTTP request
     * @param string $header  Header to be set for the HTTP request
     *
     * @return array<int, mixed>
     */
    private function getCurlOptions(string $method, $content, string $header): array
    {
        $options = [
            CURLOPT_USERAGENT => 'phpMyAdmin',
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 10,
        ];

        $caInfo = $this->getCaInfo(CaBundle::getSystemCaRootBundlePath());
        if (isset($caInfo['capath'])) {
            $options[CURLOPT_CAPATH] = $caInfo['capath'];
        } elseif (isset($caInfo['cafile'])) {
            $options[CURLOPT_CAINFO] = $caInfo['cafile'];
        }

        if ($this->proxyUrl !== '') {
            $options[CURLOPT_PROXY] = $this->proxyUrl;
            if ($this->proxyUser !== '') {
                $options[CURLOPT_PROXYUSERPWD] = $this->proxyUser . ':' . $this->proxyPass;
            }
        }

        if ($method !== 'GET') {
            $options[CURLOPT_CUSTOMREQUEST] = $method;
        }

        if ($header !== '') {
            $options[CURLOPT_HTTPHEADER] = [$header];
        }

        if ($method === 'POST') {
            $options[CURLOPT_POSTFIELDS] = $content;
        }

        return $options;
    }

    /**
     * Returns the stream context options of the file_get_contents request
     *
     * @param string $method  HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param mixed  $content Content to be sent with HTTP request
     * @param string $header  Header to be set for the HTTP request
     *
     * @return array<string, array<string, mixed>>
     */
    private function getStreamContextOptions(string $method, $content, string $header): array
    {
        $headers = ['Accept: */*'];
        if ($header !== '') {
            $headers[] = $header;
        }

        $http = [
            'method' => $method,
            'request_fulluri' => true,
            'timeout' => 10,
            'user_agent' => 'phpMyAdmin',
        ];

        if ($method === 'POST') {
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

        $ssl = ['verify_peer' => true, 'verify_peer_name' => true];
        $ssl += $this->getCaInfo(CaBundle::getSystemCaRootBundlePath());

        return ['http' => $http, 'ssl' => $ssl];
    }

    /**
     * Returns the status code of the response, or null when there was no response
     *
     * @param string[] $responseHeaders Headers as set by the HTTP stream wrapper
     */
    private function getStatusCode(array $responseHeaders): ?int
    {
        if (preg_match('#^HTTP/[0-9.]+\s+([0-9]+)#', $responseHeaders[0] ?? '', $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * Creates HTTP request using curl
     *
     * @param string $url              Url to send the request
     * @param string $method           HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param bool   $returnOnlyStatus If set to true, the method would only return response status
     * @param mixed  $content          Content to be sent with HTTP request
     * @param string $header           Header to be set for the HTTP request
     *
     * @return string|bool|null
     */
    private function curl(
        $url,
        $method,
        $returnOnlyStatus = false,
        $content = null,
        $header = ''
    ) {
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

        return $this->response($response, curl_getinfo($curlHandle, CURLINFO_HTTP_CODE), $returnOnlyStatus);
    }

    /**
     * Creates HTTP request using file_get_contents
     *
     * @param string $url              Url to send the request
     * @param string $method           HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param bool   $returnOnlyStatus If set to true, the method would only return response status
     * @param mixed  $content          Content to be sent with HTTP request
     * @param string $header           Header to be set for the HTTP request
     *
     * @return string|bool|null
     */
    private function fopen(
        $url,
        $method,
        $returnOnlyStatus = false,
        $content = null,
        $header = ''
    ) {
        $context = stream_context_create($this->getStreamContextOptions($method, $content, $header));
        $response = @file_get_contents($url, false, $context);

        if (function_exists('http_get_last_response_headers')) {
            // phpcs:ignore SlevomatCodingStandard.Namespaces.ReferenceUsedNamesOnly.ReferenceViaFullyQualifiedName
            $http_response_header = \http_get_last_response_headers();
        }

        return $this->response($response, $this->getStatusCode($http_response_header ?? []), $returnOnlyStatus);
    }

    /**
     * Creates HTTP request
     *
     * @param string $url              Url to send the request
     * @param string $method           HTTP request method (GET, POST, PUT, DELETE, etc)
     * @param bool   $returnOnlyStatus If set to true, the method would only return response status
     * @param mixed  $content          Content to be sent with HTTP request
     * @param string $header           Header to be set for the HTTP request
     *
     * @return string|bool|null
     */
    public function create(
        $url,
        $method,
        $returnOnlyStatus = false,
        $content = null,
        $header = ''
    ) {
        if (function_exists('curl_init') && function_exists('curl_exec')) {
            return $this->curl($url, $method, $returnOnlyStatus, $content, $header);
        }

        if (ini_get('allow_url_fopen')) {
            return $this->fopen($url, $method, $returnOnlyStatus, $content, $header);
        }

        return null;
    }
}
