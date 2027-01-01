<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Controllers\Table;

use PhpMyAdmin\Config;
use PhpMyAdmin\Controllers\Table\FindReplaceController;
use PhpMyAdmin\Current;
use PhpMyAdmin\Dbal\DatabaseInterface;
use PhpMyAdmin\DbTableExists;
use PhpMyAdmin\Http\Factory\ServerRequestFactory;
use PhpMyAdmin\Template;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Tests\Stubs\ResponseRenderer;
use PHPUnit\Framework\Attributes\CoversClass;
use ReflectionMethod;
use ReflectionProperty;

#[CoversClass(FindReplaceController::class)]
final class FindReplaceControllerTest extends AbstractTestCase
{
    public function testReplace(): void
    {
        Current::$database = 'test_db';
        Current::$table = 'test_table';

        $dbiDummy = $this->createDbiDummy();
        $dbiDummy->addSelectDb('test_db');
        $dbiDummy->addResult('SHOW TABLES FROM `test_db` LIKE \'test\\\\_table\';', [['test_table']]);
        $dbiDummy->addResult('SELECT @@character_set_connection', [['utf8mb4']]);
        // phpcs:ignore Generic.Files.LineLength.TooLong
        $dbiDummy->addResult('UPDATE `test_table` SET `id` = REPLACE(`id`, \'Field\', \'Column\') WHERE `id` LIKE \'%Field%\' COLLATE utf8mb4_bin', true);
        $dbi = $this->createDatabaseInterface($dbiDummy);
        DatabaseInterface::$instance = $dbi;

        $responseRenderer = new ResponseRenderer();
        $config = new Config();
        $controller = new FindReplaceController(
            $responseRenderer,
            new Template($config),
            $dbi,
            new DbTableExists($dbi),
            $config,
        );

        $request = ServerRequestFactory::create()->createServerRequest('GET', 'http://example.com/')
            ->withParsedBody([
                'db' => 'test_db',
                'table' => 'test_table',
                'replace' => '1',
                'replaceWith' => 'Column',
                'columnIndex' => '0',
                'findString' => 'Field',
            ]);

        $controller($request);

        self::assertStringContainsString(
            '<pre><code class="sql" dir="ltr">'
            . 'UPDATE `test_table` SET `id` = REPLACE(`id`, \'Field\', \'Column\')'
            . ' WHERE `id` LIKE \'%Field%\' COLLATE utf8mb4_bin'
            . '</code></pre>',
            $responseRenderer->getHTMLResult(),
        );
        self::assertSame([], $responseRenderer->getJSONResult());
    }

    public function testReplaceWithRegex(): void
    {
        Current::$database = 'test_db';
        Current::$table = 'test_table';

        $dbiDummy = $this->createDbiDummy();
        $dbiDummy->addSelectDb('test_db');
        $dbiDummy->addResult('SHOW TABLES FROM `test_db` LIKE \'test\\\\_table\';', [['test_table']]);
        $dbiDummy->addResult('SELECT @@character_set_connection', [['utf8mb4']]);
        // phpcs:ignore Generic.Files.LineLength.TooLong
        $dbiDummy->addResult('SELECT `id`, 1, COUNT(*) FROM `test_db`.`test_table` WHERE `id` RLIKE \'Field\' COLLATE utf8mb4_bin GROUP BY `id`, CAST(`id` AS BINARY) ORDER BY `id` ASC', []);
        // phpcs:ignore Generic.Files.LineLength.TooLong
        $dbiDummy->addResult('UPDATE `test_table` SET `id` = `id` WHERE `id` RLIKE \'Field\' COLLATE utf8mb4_bin', true);
        $dbi = $this->createDatabaseInterface($dbiDummy);
        DatabaseInterface::$instance = $dbi;

        $responseRenderer = new ResponseRenderer();
        $config = new Config();
        $controller = new FindReplaceController(
            $responseRenderer,
            new Template($config),
            $dbi,
            new DbTableExists($dbi),
            $config,
        );

        $request = ServerRequestFactory::create()->createServerRequest('GET', 'http://example.com/')
            ->withParsedBody([
                'db' => 'test_db',
                'table' => 'test_table',
                'replace' => '1',
                'useRegex' => 'On',
                'replaceWith' => 'Column',
                'columnIndex' => '0',
                'findString' => 'Field',
            ]);

        $controller($request);

        self::assertStringContainsString(
            '<pre><code class="sql" dir="ltr">'
            . 'UPDATE `test_table` SET `id` = `id` WHERE `id` RLIKE \'Field\' COLLATE utf8mb4_bin'
            . '</code></pre>',
            $responseRenderer->getHTMLResult(),
        );
        self::assertSame([], $responseRenderer->getJSONResult());
    }

    public function testReplaceWithRegexKeepsLetterCase(): void
    {
        Current::$database = 'db';
        Current::$table = 'table';

        $dbi = $this->createMock(DatabaseInterface::class);
        $dbi->method('quoteString')
            ->willReturnCallback(static fn (string $string): string => "'" . $string . "'");
        $dbi->expects(self::once())
            ->method('fetchResult')
            ->with(
                'SELECT `Field1`, 1, COUNT(*) FROM `db`.`table`'
                . " WHERE `Field1` RLIKE '[0-9]' COLLATE utf8mb4_bin"
                . ' GROUP BY `Field1`, CAST(`Field1` AS BINARY) ORDER BY `Field1` ASC',
                0,
            )
            ->willReturn([
                'AB1' => ['AB1', 1, 1],
                'Ab1' => ['Ab1', 1, 1],
            ]);

        $config = new Config();
        $responseRenderer = new ResponseRenderer($config);
        $tableSearch = new FindReplaceController(
            $responseRenderer,
            new Template($config),
            $dbi,
            new DbTableExists($dbi),
            $config,
        );

        (new ReflectionProperty(FindReplaceController::class, 'columnNames'))->setValue($tableSearch, ['Field1']);
        (new ReflectionMethod(FindReplaceController::class, 'replace'))->invokeArgs(
            $tableSearch,
            [0, '[0-9]', 'X', true, 'utf8mb4'],
        );

        $result = 'UPDATE `table` SET `Field1` = CASE'
            . "\n WHEN `Field1` = 'AB1' COLLATE utf8mb4_bin THEN 'ABX'"
            . "\n WHEN `Field1` = 'Ab1' COLLATE utf8mb4_bin THEN 'AbX' END"
            . " WHERE `Field1` RLIKE '[0-9]' COLLATE utf8mb4_bin";

        self::assertSame($result, Current::$sqlQuery);
    }
}
