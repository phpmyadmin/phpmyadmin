<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Config;

use PhpMyAdmin\Clock\Clock;
use PhpMyAdmin\Config;
use PhpMyAdmin\Config\ConfigFile;
use PhpMyAdmin\Config\UserPreferences;
use PhpMyAdmin\Config\UserPreferencesHandler;
use PhpMyAdmin\ConfigStorage\Relation;
use PhpMyAdmin\Current;
use PhpMyAdmin\Error\Error;
use PhpMyAdmin\Error\ErrorHandler;
use PhpMyAdmin\I18n\LanguageManager;
use PhpMyAdmin\Template;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Theme\ThemeManager;
use PHPUnit\Framework\Attributes\CoversClass;

use function array_map;
use function array_values;

#[CoversClass(UserPreferencesHandler::class)]
final class UserPreferencesHandlerTest extends AbstractTestCase
{
    public function testSetUserValue(): void
    {
        $config = new Config();
        $dbi = $this->createDatabaseInterface();
        $userPreferencesHandler = new UserPreferencesHandler(
            $config,
            $dbi,
            new UserPreferences($dbi, new Relation($dbi, $config), new Template($config), $config, new Clock()),
            new LanguageManager($config),
            new ThemeManager(),
            new ErrorHandler(),
        );
        $userPreferencesHandler->setUserValue('Lang', 'cs', 'en');
        $userPreferencesHandler->setUserValue('Servers/1/hide_db', 'cfg_val_1', cookieName: 'TEST_COOKIE_USER_VAL');
        self::assertSame('cfg_val_1', $userPreferencesHandler->getUserValue('TEST_COOKIE_USER_VAL', 'fail'));
    }

    public function testUpdateConfigValue(): void
    {
        $config = new Config();
        $dbi = $this->createDatabaseInterface();
        $userPreferencesHandler = new UserPreferencesHandler(
            $config,
            $dbi,
            new UserPreferences($dbi, new Relation($dbi, $config), new Template($config), $config, new Clock()),
            new LanguageManager($config),
            new ThemeManager(),
            new ErrorHandler(),
        );
        $userPreferencesHandler->updateConfigValue('NavigationWidth', 300);
        self::assertSame(300, $config->config->NavigationWidth);
    }

    public function testGetUserValue(): void
    {
        $config = new Config();
        $dbi = $this->createDatabaseInterface();
        $userPreferencesHandler = new UserPreferencesHandler(
            $config,
            $dbi,
            new UserPreferences($dbi, new Relation($dbi, $config), new Template($config), $config, new Clock()),
            new LanguageManager($config),
            new ThemeManager(),
            new ErrorHandler(),
        );
        self::assertSame('val', $userPreferencesHandler->getUserValue('test_val', 'val'));
    }

    public function testLoadUserPreferencesReportsRejectedCollation(): void
    {
        Current::$server = 1;
        $errorHandler = new ErrorHandler();
        $config = new Config();
        $dummyDbi = $this->createDbiDummy();
        $dummyDbi->addResult('SET collation_connection = \'unknown_ci\';', false);
        $dbi = $this->createDatabaseInterface($dummyDbi);
        $themeManager = new ThemeManager();

        $_SESSION['cache'] = [
            'server_1' => [
                'userprefs' => [
                    'DefaultConnectionCollation' => 'unknown_ci',
                    'ThemeDefault' => $themeManager->theme->getId(),
                ],
                'userprefs_type' => 'session',
                'config_mtime' => $config->sourceMtime,
            ],
        ];

        $userPreferencesHandler = new UserPreferencesHandler(
            $config,
            $dbi,
            new UserPreferences($dbi, new Relation($dbi, $config), new Template($config), $config, new Clock()),
            new LanguageManager($config),
            $themeManager,
            $errorHandler,
        );
        $userPreferencesHandler->loadUserPreferences();

        $dummyDbi->assertAllQueriesConsumed();
        self::assertSame(
            ['Failed to set configured collation connection!'],
            array_values(array_map(
                static fn (Error $error): string => $error->getMessage(),
                $errorHandler->getCurrentErrors(),
            )),
        );
    }

    public function testLoadUserPreferencesNormalizesInvalidLoginCookieValidityForForm(): void
    {
        Current::$server = 1;
        $config = new Config();
        $config->set('DefaultConnectionCollation', '');
        $dbi = $this->createDatabaseInterface();
        $themeManager = new ThemeManager();

        $_SESSION['cache'] = [
            'server_1' => [
                'userprefs' => [
                    'LoginCookieValidity' => '',
                    'ThemeDefault' => $themeManager->theme->getId(),
                ],
                'userprefs_type' => 'session',
                'config_mtime' => $config->sourceMtime,
            ],
        ];

        $userPreferences = new UserPreferences(
            $dbi,
            new Relation($dbi, $config),
            new Template($config),
            $config,
            new Clock(),
        );
        $userPreferencesHandler = new UserPreferencesHandler(
            $config,
            $dbi,
            $userPreferences,
            new LanguageManager($config),
            $themeManager,
            new ErrorHandler(),
        );

        $userPreferencesHandler->getLoginCookieValidityFromCache(1);
        $userPreferencesHandler->loadUserPreferences();

        self::assertSame(1440, $config->config->LoginCookieValidity);
        $configFile = new ConfigFile($config->baseSettings);
        $userPreferences->pageInit($configFile);
        self::assertSame(1440, $configFile->getValue('LoginCookieValidity'));
        self::assertArrayNotHasKey('LoginCookieValidity', $configFile->getConfigArray());
    }

    public function testInvalidLoginCookieValidityPreservesConfiguredValue(): void
    {
        Current::$server = 1;
        $config = new Config();
        $config->set('LoginCookieValidity', 3600);
        $config->baseSettings['LoginCookieValidity'] = 3600;
        $dbi = $this->createDatabaseInterface();
        $_SESSION['cache'] = [
            'server_1' => [
                'userprefs' => ['LoginCookieValidity' => ''],
                'userprefs_type' => 'session',
            ],
        ];

        $userPreferencesHandler = new UserPreferencesHandler(
            $config,
            $dbi,
            new UserPreferences($dbi, new Relation($dbi, $config), new Template($config), $config, new Clock()),
            new LanguageManager($config),
            new ThemeManager(),
            new ErrorHandler(),
        );
        $userPreferencesHandler->getLoginCookieValidityFromCache(1);
        $userPreferencesHandler->loadUserPreferences(true);

        self::assertSame(3600, $config->config->LoginCookieValidity);
        self::assertSame(3600, $config->settings['LoginCookieValidity']);
        $cache = $_SESSION['cache'] ?? null;
        self::assertIsArray($cache);
        $serverCache = $cache['server_1'] ?? null;
        self::assertIsArray($serverCache);
        $userprefs = $serverCache['userprefs'] ?? null;
        self::assertIsArray($userprefs);
        self::assertArrayNotHasKey('LoginCookieValidity', $userprefs);
    }

    public function testValidLoginCookieValidityIsNormalizedInCache(): void
    {
        Current::$server = 1;
        $config = new Config();
        $dbi = $this->createDatabaseInterface();
        $_SESSION['cache'] = [
            'server_1' => [
                'userprefs' => ['LoginCookieValidity' => '1800'],
                'userprefs_type' => 'session',
            ],
        ];

        $userPreferencesHandler = new UserPreferencesHandler(
            $config,
            $dbi,
            new UserPreferences($dbi, new Relation($dbi, $config), new Template($config), $config, new Clock()),
            new LanguageManager($config),
            new ThemeManager(),
            new ErrorHandler(),
        );
        $userPreferencesHandler->getLoginCookieValidityFromCache(1);
        $userPreferencesHandler->loadUserPreferences(true);

        self::assertSame(1800, $config->config->LoginCookieValidity);
        self::assertSame(1800, $config->settings['LoginCookieValidity']);
        $cache = $_SESSION['cache'] ?? null;
        self::assertIsArray($cache);
        $serverCache = $cache['server_1'] ?? null;
        self::assertIsArray($serverCache);
        $userprefs = $serverCache['userprefs'] ?? null;
        self::assertIsArray($userprefs);
        self::assertSame(1800, $userprefs['LoginCookieValidity'] ?? null);
    }
}
