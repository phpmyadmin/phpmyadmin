<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Selenium;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Large;

#[CoversNothing]
#[Large]
class LoginTest extends TestBase
{
    /**
     * Do not automatically log in before each test
     */
    protected bool $login = false;

    /**
     * Test for successful login
     */
    public function testSuccessfulLogin(): void
    {
        $this->login();
        $this->waitForElement('xpath', '//*[@id="server-breadcrumb"]');
        self::assertTrue($this->isSuccessLogin());
    }

    /**
     * Test for unsuccessful login
     */
    public function testLoginWithWrongPassword(): void
    {
        $this->login('Admin', 'Admin');
        $this->waitForElement('xpath', '//*[@class="alert alert-danger" and contains(.,\'Access denied for\')]');
        self::assertTrue($this->isUnsuccessLogin());
    }

    public function testLogout(): void
    {
        $this->login();
        $this->waitForElement('xpath', '//*[@id="server-breadcrumb"]');

        $this->byCssSelector('img.icon.ic_s_loggoff')->click();

        $this->waitForElement('id', 'input_username');
        self::assertFalse($this->isLoggedIn());
    }
}
