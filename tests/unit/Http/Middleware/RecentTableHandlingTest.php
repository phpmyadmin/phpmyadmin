<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Http\Middleware;

use PhpMyAdmin\Config;
use PhpMyAdmin\Dbal\DatabaseInterface;
use PhpMyAdmin\Favorites\RecentFavoriteTable;
use PhpMyAdmin\Favorites\RecentFavoriteTables;
use PhpMyAdmin\Favorites\TableType;
use PhpMyAdmin\Http\CallbackStream;
use PhpMyAdmin\Http\Factory\ResponseFactory;
use PhpMyAdmin\Http\Factory\ServerRequestFactory;
use PhpMyAdmin\Http\Middleware\RecentTableHandling;
use PhpMyAdmin\Identifiers\DatabaseName;
use PhpMyAdmin\Identifiers\TableName;
use PhpMyAdmin\Message;
use PhpMyAdmin\Tests\AbstractTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\Http\Server\RequestHandlerInterface;
use ReflectionProperty;

#[CoversClass(RecentTableHandling::class)]
final class RecentTableHandlingTest extends AbstractTestCase
{
    public function testProcess(): void
    {
        $dbiDummy = $this->createDbiDummy();
        DatabaseInterface::$instance = $this->createDatabaseInterface($dbiDummy);

        $dbiDummy->addResult('SHOW TABLES FROM `test_db` LIKE \'test\\\\_table\';', [['test_table']]);

        $config = new Config();

        $request = ServerRequestFactory::create()->createServerRequest('GET', 'https://example.com/')
            ->withQueryParams(['db' => 'test_db', 'table' => 'test_table']);

        $response = ResponseFactory::create()->createResponse();
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->with($request)->willReturn($response);

        $reflectionProperty = new ReflectionProperty(RecentFavoriteTables::class, 'instances');
        $reflectionProperty->setValue(null, []);
        $recentTables = RecentFavoriteTables::getInstance(TableType::Recent);
        self::assertSame([], $recentTables->getTables());

        $actualResponse = (new RecentTableHandling($config))->process($request, $handler);

        self::assertSame($response, $actualResponse);
        self::assertSame('', (string) $actualResponse->getBody());
        self::assertEquals(
            [new RecentFavoriteTable(DatabaseName::from('test_db'), TableName::from('test_table'))],
            $recentTables->getTables(),
        );

        $dbiDummy->assertAllQueriesConsumed();
        $reflectionProperty->setValue(null, []);
    }

    public function testProcessDoesNotWriteToUnwritableBody(): void
    {
        $config = new Config();

        $request = ServerRequestFactory::create()->createServerRequest('GET', 'https://example.com/')
            ->withQueryParams(['db' => 'test_db', 'table' => 'test_table']);

        $response = ResponseFactory::create()->createResponse()
            ->withBody(new CallbackStream(static fn (): string => 'streamed'));
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->with($request)->willReturn($response);

        $recentTables = $this->createMock(RecentFavoriteTables::class);
        (new ReflectionProperty(RecentFavoriteTables::class, 'tableType'))->setValue($recentTables, TableType::Recent);
        (new ReflectionProperty(RecentFavoriteTables::class, 'serverId'))->setValue($recentTables, 1);
        $recentTables->expects(self::once())->method('add')->willReturn(Message::error('Could not save recent table!'));

        $reflectionProperty = new ReflectionProperty(RecentFavoriteTables::class, 'instances');
        $reflectionProperty->setValue(null, [TableType::Recent->value => $recentTables]);

        $actualResponse = (new RecentTableHandling($config))->process($request, $handler);

        self::assertSame($response, $actualResponse);
        self::assertSame('streamed', (string) $actualResponse->getBody());

        $reflectionProperty->setValue(null, []);
    }
}
