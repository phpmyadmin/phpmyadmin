<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests;

use PhpMyAdmin\Config;
use PhpMyAdmin\Logging;
use PHPUnit\Framework\Attributes\CoversClass;

use function file_get_contents;
use function is_file;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

#[CoversClass(Logging::class)]
class LoggingTest extends AbstractTestCase
{
    public function testGetLogMessage(): void
    {
        $_SERVER['REMOTE_ADDR'] = '0.0.0.0';
        $log = Logging::getLogMessage('user', 'ok', '');
        self::assertSame('user authenticated: user from 0.0.0.0', $log);
        $log = Logging::getLogMessage('user', 'error', '');
        self::assertSame('user denied: user (error) from 0.0.0.0', $log);

        $log = Logging::getLogMessage('sqluser', 'ok', 'sqlserver1');
        self::assertSame('user authenticated: sqluser@sqlserver1 from 0.0.0.0', $log);
        $log = Logging::getLogMessage('sqluser', 'mysql-denied', 'sqlserver2');
        self::assertSame('user denied: sqluser@sqlserver2 (mysql-denied) from 0.0.0.0', $log);
    }

    public function testLogUser(): void
    {
        $logFile = tempnam(sys_get_temp_dir(), 'pma_auth_log_');
        self::assertIsString($logFile);

        try {
            $_SERVER['REMOTE_ADDR'] = '1.2.3.4';
            $config = new Config();
            $config->set('AuthLog', $logFile);
            $config->set('AuthLogSuccess', false);
            $config->selectedServer['host'] = 'sqlserver1';

            Logging::logUser($config, 'sqluser', 'ok');
            self::assertSame('', file_get_contents($logFile));

            $config->set('AuthLogSuccess', true);
            Logging::logUser($config, 'sqluser', 'ok');
            $content = file_get_contents($logFile);
            self::assertIsString($content);
            self::assertStringContainsString(
                'phpmyadmin: user authenticated: sqluser@sqlserver1 from 1.2.3.4',
                $content,
            );

            $config->selectedServer['host'] = 'sqlserver2';
            Logging::logUser($config, 'sqluser', 'mysql-denied');
            $content = file_get_contents($logFile);
            self::assertIsString($content);
            self::assertStringContainsString(
                'phpmyadmin: user denied: sqluser@sqlserver2 (mysql-denied) from 1.2.3.4',
                $content,
            );

            $config->selectedServer['host'] = '';
            Logging::logUser($config, 'sqluser', 'mysql-denied');
            $content = file_get_contents($logFile);
            self::assertIsString($content);
            self::assertStringContainsString('phpmyadmin: user denied: sqluser (mysql-denied) from 1.2.3.4', $content);
        } finally {
            if (is_file($logFile)) {
                unlink($logFile);
            }
        }
    }
}
