<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Theme;

use PhpMyAdmin\Config;
use PhpMyAdmin\Current;
use PhpMyAdmin\Exceptions\MissingTheme;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Theme\ThemeManager;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ThemeManager::class)]
class ThemeManagerTest extends AbstractTestCase
{
    /**
     * SetUp for test cases
     */
    protected function setUp(): void
    {
        parent::setUp();

        Current::$server = 99;
    }

    /**
     * Test for ThemeManager::getThemeCookieName
     */
    public function testCookieName(): void
    {
        $tm = new ThemeManager();
        self::assertSame('pma_theme', $tm->getThemeCookieName());
    }

    /**
     * Test for ThemeManager::getThemeCookieName
     */
    public function testPerServerCookieName(): void
    {
        $tm = new ThemeManager();
        $tm->setThemePerServer(true);
        self::assertSame('pma_theme-99', $tm->getThemeCookieName());
    }

    public function testGetThemesArray(): void
    {
        $tm = new ThemeManager();
        $tm->initializeTheme();
        $themes = $tm->getThemesArray();
        self::assertArrayHasKey(0, $themes);
    }

    /**
     * Test for setThemeCookie
     */
    public function testSetThemeCookie(): void
    {
        $tm = new ThemeManager();
        $tm->theme->id = 'theme_id';
        $tm->setThemeCookie();
        self::assertNotSame('', $tm->getThemeCookie());
    }

    public function testInitializeThemeFallsBackWhenDefaultThemeIsMissing(): void
    {
        $config = new Config();
        $config->set('ThemeDefault', 'missing-theme');
        Config::$instance = $config;
        $_COOKIE = [];

        $tm = new ThemeManager();
        $tm->initializeTheme();

        self::assertSame(ThemeManager::FALLBACK_THEME, $tm->themeDefault);
        self::assertSame(ThemeManager::FALLBACK_THEME, $tm->activeTheme);
        self::assertSame(ThemeManager::FALLBACK_THEME, $tm->theme->getId());
    }

    public function testInitializeThemeFallsBackToDefaultThemeWhenCookieThemeIsMissing(): void
    {
        $config = new Config();
        $config->set('ThemeDefault', 'metro');
        Config::$instance = $config;
        $_COOKIE = ['pma_theme' => 'boodark-nord'];

        $tm = new ThemeManager();
        $tm->initializeTheme();

        self::assertSame('metro', $tm->themeDefault);
        self::assertSame('metro', $tm->activeTheme);
        self::assertSame('metro', $tm->theme->getId());
    }

    public function testInitializeThemeFallsBackToFallbackThemeWhenBothDefaultAndCookieAreMissing(): void
    {
        $config = new Config();
        $config->set('ThemeDefault', 'missing-default');
        Config::$instance = $config;
        $_COOKIE = ['pma_theme' => 'missing-cookie'];

        $tm = new ThemeManager();
        $tm->initializeTheme();

        self::assertSame(ThemeManager::FALLBACK_THEME, $tm->themeDefault);
        self::assertSame(ThemeManager::FALLBACK_THEME, $tm->activeTheme);
        self::assertSame(ThemeManager::FALLBACK_THEME, $tm->theme->getId());
    }

    public function testInitializeThemeUsesValidCookieWhenDefaultThemeIsMissing(): void
    {
        $config = new Config();
        $config->set('ThemeDefault', 'missing-default');
        Config::$instance = $config;
        $_COOKIE = ['pma_theme' => 'metro'];

        $tm = new ThemeManager();
        $tm->initializeTheme();

        self::assertSame(ThemeManager::FALLBACK_THEME, $tm->themeDefault);
        self::assertSame('metro', $tm->activeTheme);
        self::assertSame('metro', $tm->theme->getId());
    }

    public function testSetActiveThemeThrowsOnMissingTheme(): void
    {
        $tm = new ThemeManager();
        $tm->loadThemes();

        $this->expectException(MissingTheme::class);
        $this->expectExceptionMessage('Theme missing-theme not found!');
        $tm->setActiveTheme('missing-theme');
    }
}
