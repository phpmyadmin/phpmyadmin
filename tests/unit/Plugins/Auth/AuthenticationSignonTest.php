<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Plugins\Auth;

use PhpMyAdmin\Config;
use PhpMyAdmin\Config\Settings\Server;
use PhpMyAdmin\Core;
use PhpMyAdmin\Current;
use PhpMyAdmin\Dbal\DatabaseInterface;
use PhpMyAdmin\Exceptions\AuthenticationFailure;
use PhpMyAdmin\Exceptions\ExitException;
use PhpMyAdmin\Plugins\Auth\AuthenticationSignon;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Tests\Stubs\ResponseRenderer;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Random\Randomizer;

use function session_get_cookie_params;
use function session_id;
use function session_name;

use const PHP_VERSION_ID;

#[CoversClass(AuthenticationSignon::class)]
#[UsesClass(Core::class)]
#[AllowMockObjectsWithoutExpectations]
class AuthenticationSignonTest extends AbstractTestCase
{
    protected AuthenticationSignon $object;

    /**
     * Configures global environment.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->setLanguage();

        DatabaseInterface::$instance = $this->createDatabaseInterface();
        Current::$database = 'db';
        Current::$table = 'table';
        $this->object = new AuthenticationSignon(new ResponseRenderer(), new Randomizer());
    }

    public function testAuth(): void
    {
        Current::$server = 0;
        Config::getInstance()->selectedServer['SignonURL'] = '';
        $_REQUEST = [];
        $responseRenderer = new ResponseRenderer();
        $responseRenderer->setAjax(false);
        $this->object = new AuthenticationSignon($responseRenderer, new Randomizer());
        $response = $this->object->showLoginForm();
        self::assertStringContainsString('You must set SignonURL!', (string) $response->getBody());
    }

    public function testAuthLogoutURL(): void
    {
        $config = Config::getInstance();
        $config->selectedServer['SignonURL'] = 'https://example.com/SignonURL';
        $config->selectedServer['LogoutURL'] = 'https://example.com/logoutURL';

        $response = $this->object->logOut();

        self::assertSame(['https://example.com/logoutURL'], $response->getHeader('Location'));
        self::assertSame(302, $response->getStatusCode());
    }

    public function testAuthLogout(): void
    {
        $config = Config::getInstance();
        $config->selectedServer['SignonURL'] = 'https://example.com/SignonURL';
        $config->selectedServer['LogoutURL'] = '';

        $response = $this->object->logOut();

        self::assertSame(['https://example.com/SignonURL'], $response->getHeader('Location'));
        self::assertSame(302, $response->getStatusCode());
    }

    public function testAuthCheckEmpty(): void
    {
        Config::getInstance()->selectedServer['SignonURL'] = 'https://example.com/SignonURL';
        $_SESSION['LAST_SIGNON_URL'] = 'https://example.com/SignonDiffURL';

        self::assertFalse(
            $this->object->readCredentials(),
        );
    }

    public function testAuthCheckSession(): void
    {
        $config = Config::getInstance();
        $config->selectedServer['SignonURL'] = 'https://example.com/SignonURL';
        $_SESSION['LAST_SIGNON_URL'] = 'https://example.com/SignonURL';
        $config->selectedServer['SignonScript'] = './examples/signon-script.php';
        $config->selectedServer['SignonSession'] = 'session123';
        $config->selectedServer['SignonCookieParams'] = [];
        $config->selectedServer['host'] = 'localhost';
        $config->selectedServer['port'] = '80';
        $config->selectedServer['user'] = 'user';

        self::assertTrue(
            $this->object->readCredentials(),
        );

        self::assertSame('user', $this->object->user);

        self::assertSame('password', $this->object->password);

        self::assertSame('https://example.com/SignonURL', $_SESSION['LAST_SIGNON_URL']);
    }

    public function testAuthCheckToken(): void
    {
        $_SESSION = [' PMA_token ' => 'eefefef'];

        $config = Config::getInstance();
        $config->selectedServer = (new Server([
            'SignonURL' => 'https://example.com/SignonURL',
            'SignonSession' => 'session123',
            'SignonCookieParams' => [],
            'host' => 'localhost',
            'port' => '80',
            'user' => 'user',
            'SignonScript' => '',
        ]))->asArray();
        $_COOKIE['session123'] = true;
        $_SESSION['PMA_single_signon_user'] = 'user123';
        $_SESSION['PMA_single_signon_password'] = 'pass123';
        $_SESSION['PMA_single_signon_host'] = 'local';
        $_SESSION['PMA_single_signon_port'] = '12';
        $_SESSION['PMA_single_signon_cfgupdate'] = ['foo' => 'bar'];
        $_SESSION['PMA_single_signon_token'] = 'pmaToken';
        $sessionName = session_name();
        $sessionID = session_id();

        $response = $this->object->logOut();

        self::assertSame(['https://example.com/SignonURL'], $response->getHeader('Location'));
        self::assertSame(302, $response->getStatusCode());

        self::assertSame(
            (new Server([
                'SignonURL' => 'https://example.com/SignonURL',
                'SignonScript' => '',
                'SignonSession' => 'session123',
                'SignonCookieParams' => [],
                'host' => 'localhost',
                'port' => '80',
                'user' => 'user',
            ]))->asArray(),
            $config->selectedServer,
        );

        self::assertSame(
            $sessionName,
            session_name(),
        );

        self::assertSame(
            $sessionID,
            session_id(),
        );

        self::assertArrayNotHasKey('LAST_SIGNON_URL', $_SESSION);
    }

    public function testAuthCheckKeep(): void
    {
        $config = Config::getInstance();
        $config->selectedServer['SignonURL'] = 'https://example.com/SignonURL';
        $config->selectedServer['SignonSession'] = 'session123';
        $config->selectedServer['SignonCookieParams'] = [];
        $config->selectedServer['host'] = 'localhost';
        $config->selectedServer['port'] = '80';
        $config->selectedServer['user'] = 'user';
        $config->selectedServer['SignonScript'] = '';
        $_COOKIE['session123'] = true;
        $_REQUEST['old_usr'] = '';
        $_SESSION['PMA_single_signon_user'] = 'user123';
        $_SESSION['PMA_single_signon_password'] = 'pass123';
        $_SESSION['PMA_single_signon_host'] = 'local';
        $_SESSION['PMA_single_signon_port'] = '12';
        $_SESSION['PMA_single_signon_cfgupdate'] = ['foo' => 'bar'];
        $_SESSION['PMA_single_signon_token'] = 'pmaToken';
        $_SESSION['PMA_single_signon_HMAC_secret'] = 'signonSecret';

        for ($request = 0; $request < 2; $request++) {
            unset($_SESSION[' PMA_token '], $_SESSION[' HMAC_secret ']);
            $this->object = new AuthenticationSignon(new ResponseRenderer(), new Randomizer());

            self::assertTrue($this->object->readCredentials());
            self::assertSame('user123', $this->object->user);
            self::assertSame('pass123', $this->object->password);
            self::assertSame('pmaToken', self::sessionString(' PMA_token '));
            self::assertSame('signonSecret', self::sessionString('PMA_single_signon_HMAC_secret'));
            self::assertSame('signonSecret', self::sessionString(' HMAC_secret '));
        }
    }

    public function testReadCredentialsPersistsHmacSecret(): void
    {
        $config = Config::getInstance();
        $config->selectedServer['SignonScript'] = '';
        $config->selectedServer['SignonSession'] = 'session123';
        $_COOKIE['session123'] = true;
        /** @var array<string, mixed> $_SESSION */
        $_SESSION = [
            'PMA_single_signon_user' => 'user123',
            'PMA_single_signon_token' => 'pmaToken',
        ];

        self::assertTrue($this->object->readCredentials());
        $secret = self::sessionString('PMA_single_signon_HMAC_secret');
        self::assertNotSame('', $secret);
        self::assertSame($secret, self::sessionString(' HMAC_secret '));
        $whereClause = '`id` = 1';
        $signature = Core::signSqlQuery($whereClause);

        // TESTSUITE skips session switching; clear phpMyAdmin's copy for the next request.
        unset($_SESSION[' HMAC_secret ']);
        $this->object = new AuthenticationSignon(new ResponseRenderer(), new Randomizer());

        self::assertTrue($this->object->readCredentials());
        self::assertSame($secret, self::sessionString('PMA_single_signon_HMAC_secret'));
        self::assertSame($secret, self::sessionString(' HMAC_secret '));
        self::assertTrue(Core::checkSqlQuerySignature($whereClause, $signature));
        self::assertFalse(Core::checkSqlQuerySignature('`id` = 2', $signature));
        self::assertFalse(Core::checkSqlQuerySignature($whereClause, $signature . '0'));

        $_SESSION = [
            'PMA_single_signon_user' => 'user123',
            'PMA_single_signon_token' => 'newToken',
        ];
        $this->object = new AuthenticationSignon(new ResponseRenderer(), new Randomizer());

        self::assertTrue($this->object->readCredentials());
        $newSecret = self::sessionString('PMA_single_signon_HMAC_secret');
        self::assertNotSame('', $newSecret);
        self::assertNotSame($secret, $newSecret);
        self::assertSame($newSecret, self::sessionString(' HMAC_secret '));
        self::assertFalse(Core::checkSqlQuerySignature($whereClause, $signature));
    }

    public function testReadCredentialsReplacesEmptyHmacSecret(): void
    {
        $config = Config::getInstance();
        $config->selectedServer['SignonScript'] = '';
        $config->selectedServer['SignonSession'] = 'session123';
        $_COOKIE['session123'] = true;
        $_SESSION = [
            'PMA_single_signon_user' => 'user123',
            'PMA_single_signon_token' => 'pmaToken',
            'PMA_single_signon_HMAC_secret' => '',
        ];

        self::assertTrue($this->object->readCredentials());
        $secret = self::sessionString('PMA_single_signon_HMAC_secret');
        self::assertNotSame('', $secret);
        self::assertSame($secret, self::sessionString(' HMAC_secret '));
    }

    public function testReadCredentialsWithoutToken(): void
    {
        $config = Config::getInstance();
        $config->selectedServer['SignonScript'] = '';
        $config->selectedServer['SignonSession'] = 'session123';
        $_COOKIE['session123'] = true;

        foreach ([[], ['PMA_single_signon_token' => '']] as $token) {
            $_SESSION = $token + [
                'PMA_single_signon_user' => 'user123',
                ' PMA_token ' => 'existingToken',
                ' HMAC_secret ' => 'existingSecret',
            ];
            $this->object = new AuthenticationSignon(new ResponseRenderer(), new Randomizer());

            self::assertTrue($this->object->readCredentials());
            self::assertSame('existingToken', self::sessionString(' PMA_token '));
            self::assertSame('existingSecret', self::sessionString(' HMAC_secret '));
        }
    }

    /**
     * Reads a session value after readCredentials() has run, which may have changed it.
     *
     * @param non-empty-string $key
     */
    private static function sessionString(string $key): string
    {
        $session = $_SESSION ?? [];
        self::assertArrayHasKey($key, $session);
        self::assertIsString($session[$key]);

        return $session[$key];
    }

    public function testAuthSetUser(): void
    {
        $this->object->user = 'testUser123';
        $this->object->password = 'testPass123';

        self::assertTrue(
            $this->object->storeCredentials(),
        );

        $config = Config::getInstance();
        self::assertSame('testUser123', $config->selectedServer['user']);

        self::assertSame('testPass123', $config->selectedServer['password']);
    }

    public function testAuthFailsForbidden(): void
    {
        Config::getInstance()->selectedServer['SignonSession'] = 'newSession';
        $_COOKIE['newSession'] = '42';

        $this->object = $this->getMockBuilder(AuthenticationSignon::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['showLoginForm'])
            ->getMock();

        $this->object->expects(self::exactly(1))
            ->method('showLoginForm')
            ->willThrowException(new ExitException());

        try {
            $this->object->showFailure(AuthenticationFailure::emptyPasswordDeniedByConfiguration());
        } catch (ExitException) {
        }

        self::assertSame(
            'Login without a password is forbidden by configuration (see AllowNoPassword).',
            $_SESSION['PMA_single_signon_error_message'],
        );
    }

    public function testAuthFailsDeny(): void
    {
        Config::getInstance()->selectedServer['SignonSession'] = 'newSession';
        $_COOKIE['newSession'] = '42';

        $this->object = $this->getMockBuilder(AuthenticationSignon::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['showLoginForm'])
            ->getMock();

        $this->object->expects(self::exactly(1))
            ->method('showLoginForm')
            ->willThrowException(new ExitException());

        try {
            $this->object->showFailure(AuthenticationFailure::deniedByAllowDenyRules());
        } catch (ExitException) {
        }

        self::assertSame('Access denied!', $_SESSION['PMA_single_signon_error_message']);
    }

    public function testAuthFailsTimeout(): void
    {
        $config = Config::getInstance();
        $config->selectedServer['SignonSession'] = 'newSession';
        $_COOKIE['newSession'] = '42';

        $this->object = $this->getMockBuilder(AuthenticationSignon::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['showLoginForm'])
            ->getMock();

        $this->object->expects(self::exactly(1))
            ->method('showLoginForm')
            ->willThrowException(new ExitException());

        $config->set('LoginCookieValidity', '1440');

        try {
            $this->object->showFailure(AuthenticationFailure::loggedOutDueToInactivity());
        } catch (ExitException) {
        }

        self::assertSame(
            'You have been automatically logged out due to inactivity of'
            . ' 1440 seconds. Once you log in again, you should be able to'
            . ' resume the work where you left off.',
            $_SESSION['PMA_single_signon_error_message'],
        );
    }

    public function testAuthFailsMySQLError(): void
    {
        Config::getInstance()->selectedServer['SignonSession'] = 'newSession';
        $_COOKIE['newSession'] = '42';

        $this->object = $this->getMockBuilder(AuthenticationSignon::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['showLoginForm'])
            ->getMock();

        $this->object->expects(self::exactly(1))
            ->method('showLoginForm')
            ->willThrowException(new ExitException());

        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('getError')
            ->willReturn('error<123>');

        DatabaseInterface::$instance = $dbi;

        try {
            $this->object->showFailure(AuthenticationFailure::deniedByDatabaseServer());
        } catch (ExitException) {
        }

        self::assertSame('error&lt;123&gt;', $_SESSION['PMA_single_signon_error_message']);
    }

    public function testAuthFailsConnect(): void
    {
        Config::getInstance()->selectedServer['SignonSession'] = 'newSession';
        $_COOKIE['newSession'] = '42';
        DatabaseInterface::$errorNumber = null;

        $this->object = $this->getMockBuilder(AuthenticationSignon::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['showLoginForm'])
            ->getMock();

        $this->object->expects(self::exactly(1))
            ->method('showLoginForm')
            ->willThrowException(new ExitException());

        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('getError')
            ->willReturn('');

        DatabaseInterface::$instance = $dbi;

        try {
            $this->object->showFailure(AuthenticationFailure::deniedByDatabaseServer());
        } catch (ExitException) {
        }

        self::assertSame('Cannot log in to the database server.', $_SESSION['PMA_single_signon_error_message']);
    }

    public function testSetCookieParamsDefaults(): void
    {
        $this->object = $this->getMockBuilder(AuthenticationSignon::class)
        ->disableOriginalConstructor()
        ->onlyMethods(['setCookieParams'])
        ->getMock();

        $this->object->setCookieParams([]);

        $defaultOptions = [
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => false,
            'partitioned' => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        if (PHP_VERSION_ID < 80600) {
            $defaultOptions['httponly'] = false;
            $defaultOptions['samesite'] = '';
        }

        if (PHP_VERSION_ID < 80500) {
            unset($defaultOptions['partitioned']);
        }

        self::assertSame($defaultOptions, session_get_cookie_params());
    }
}
