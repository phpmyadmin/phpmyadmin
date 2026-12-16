<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Plugins;

use PhpMyAdmin\Config;
use PhpMyAdmin\Exceptions\AuthenticationPluginException;
use PhpMyAdmin\Plugins\Auth\AuthenticationConfig;
use PhpMyAdmin\Plugins\Auth\AuthenticationCookie;
use PhpMyAdmin\Plugins\Auth\AuthenticationHttp;
use PhpMyAdmin\Plugins\Auth\AuthenticationSignon;
use PhpMyAdmin\Plugins\AuthenticationPluginFactory;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Tests\Stubs\ResponseRenderer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Random\Randomizer;

#[CoversClass(AuthenticationPluginFactory::class)]
class AuthenticationPluginFactoryTest extends AbstractTestCase
{
    /**
     * @param non-empty-string $type
     * @param class-string     $class
     */
    #[DataProvider('providerForTestValidPlugins')]
    public function testValidPlugins(string $type, string $class): void
    {
        Config::getInstance()->selectedServer['auth_type'] = $type;
        $plugin = (new AuthenticationPluginFactory(new ResponseRenderer(), new Randomizer()))->create();
        self::assertInstanceOf($class, $plugin);
    }

    /** @return iterable<string, array{non-empty-string, class-string}> */
    public static function providerForTestValidPlugins(): iterable
    {
        yield 'config plugin' => ['config', AuthenticationConfig::class];
        yield 'cookie plugin' => ['cookie', AuthenticationCookie::class];
        yield 'http plugin' => ['http', AuthenticationHttp::class];
        yield 'sign on plugin' => ['signon', AuthenticationSignon::class];
    }

    public function testInvalidPlugin(): void
    {
        Config::getInstance()->selectedServer['auth_type'] = 'invalid';
        $this->expectException(AuthenticationPluginException::class);
        $this->expectExceptionMessage('Invalid authentication method set in configuration: invalid');
        (new AuthenticationPluginFactory(new ResponseRenderer(), new Randomizer()))->create();
    }

    public function testSameInstance(): void
    {
        $config = Config::getInstance();
        $config->selectedServer['auth_type'] = 'cookie';
        $responseRenderer = new ResponseRenderer();
        $factory = new AuthenticationPluginFactory($responseRenderer, new Randomizer());
        $firstInstance = $factory->create();
        $secondInstance = (new AuthenticationPluginFactory($responseRenderer, new Randomizer()))->create();
        self::assertNotSame($firstInstance, $secondInstance);
        $thirdInstance = $factory->create();
        self::assertSame($firstInstance, $thirdInstance);
        $config->selectedServer['auth_type'] = 'config';
        $forthInstance = $factory->create();
        self::assertSame($firstInstance, $forthInstance);
    }
}
