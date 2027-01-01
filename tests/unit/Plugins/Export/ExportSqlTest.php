<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Plugins\Export;

use PhpMyAdmin\Column;
use PhpMyAdmin\Config;
use PhpMyAdmin\Config\Settings\Export;
use PhpMyAdmin\ConfigStorage\Relation;
use PhpMyAdmin\ConfigStorage\RelationParameters;
use PhpMyAdmin\Current;
use PhpMyAdmin\Dbal\ConnectionType;
use PhpMyAdmin\Dbal\DatabaseInterface;
use PhpMyAdmin\Exceptions\ExportException;
use PhpMyAdmin\Export\OutputHandler;
use PhpMyAdmin\Http\Factory\ServerRequestFactory;
use PhpMyAdmin\Plugins\Export\ExportSql;
use PhpMyAdmin\Plugins\ExportType;
use PhpMyAdmin\Properties\Options\Groups\OptionsPropertyMainGroup;
use PhpMyAdmin\Properties\Options\Groups\OptionsPropertyRootGroup;
use PhpMyAdmin\Properties\Options\Groups\OptionsPropertySubgroup;
use PhpMyAdmin\Properties\Options\Items\BoolPropertyItem;
use PhpMyAdmin\Properties\Options\Items\MessageOnlyPropertyItem;
use PhpMyAdmin\Properties\Options\Items\RadioPropertyItem;
use PhpMyAdmin\Properties\Options\Items\SelectPropertyItem;
use PhpMyAdmin\Properties\Options\Items\TextPropertyItem;
use PhpMyAdmin\Properties\Options\OptionsPropertyGroup;
use PhpMyAdmin\Table\Table;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Tests\FieldHelper;
use PhpMyAdmin\Tests\Stubs\DummyResult;
use PhpMyAdmin\Transformations;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use ReflectionMethod;
use ReflectionProperty;

use function ob_get_clean;
use function ob_start;

use const MYSQLI_NUM_FLAG;
use const MYSQLI_PRI_KEY_FLAG;
use const MYSQLI_TYPE_BLOB;
use const MYSQLI_TYPE_FLOAT;
use const MYSQLI_TYPE_GEOMETRY;
use const MYSQLI_TYPE_LONG;
use const MYSQLI_TYPE_STRING;
use const MYSQLI_UNIQUE_KEY_FLAG;

#[CoversClass(ExportSql::class)]
#[Medium]
#[AllowMockObjectsWithoutExpectations]
final class ExportSqlTest extends AbstractTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Current::$database = '';
        Current::$table = '';
        Current::$lang = 'en';
        OutputHandler::$asFile = false;
    }

    public function testSetPropertiesWithHideSql(): void
    {
        // test with hide structure and hide sql as true

        $exportSql = $this->getExportSql();
        $properties = $exportSql->getProperties();
        self::assertSame('SQL', $properties->getText());
        self::assertNull($properties->getOptions());
    }

    public function testSetProperties(): void
    {
        // test with hide structure and hide sql as false
        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('getCompatibilities')
            ->willReturn(['v1', 'v2']);

        $relationParameters = RelationParameters::fromArray([
            RelationParameters::DATABASE => 'db',
            RelationParameters::RELATION => 'relation',
            RelationParameters::COLUMN_INFO => 'column_info',
            RelationParameters::REL_WORK => true,
            RelationParameters::MIME_WORK => true,
        ]);
        (new ReflectionProperty(Relation::class, 'cache'))->setValue(null, $relationParameters);

        $exportSql = $this->getExportSql($dbi, ExportType::Server);
        $properties = $exportSql->getProperties();
        self::assertSame('SQL', $properties->getText());

        $options = $properties->getOptions();

        self::assertInstanceOf(OptionsPropertyRootGroup::class, $options);

        $generalOptionsArray = $options->getProperties();

        $generalOptions = $generalOptionsArray->current();
        $generalOptionsArray->next();

        self::assertInstanceOf(OptionsPropertyMainGroup::class, $generalOptions);

        $properties = $generalOptions->getProperties();

        $property = $properties->current();
        $properties->next();

        self::assertInstanceOf(OptionsPropertySubgroup::class, $property);

        self::assertInstanceOf(
            BoolPropertyItem::class,
            $property->getSubgroupHeader(),
        );

        $leaves = $property->getProperties();

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(TextPropertyItem::class, $leaf);

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(BoolPropertyItem::class, $leaf);

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(BoolPropertyItem::class, $leaf);

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(BoolPropertyItem::class, $leaf);

        $property = $properties->current();
        $properties->next();
        self::assertInstanceOf(BoolPropertyItem::class, $property);

        $property = $properties->current();
        $properties->next();
        self::assertInstanceOf(BoolPropertyItem::class, $property);

        $property = $properties->current();
        $properties->next();
        self::assertInstanceOf(BoolPropertyItem::class, $property);

        $property = $properties->current();
        $properties->next();
        self::assertInstanceOf(BoolPropertyItem::class, $property);

        $property = $properties->current();
        $properties->next();
        self::assertInstanceOf(SelectPropertyItem::class, $property);

        self::assertSame(
            ['v1' => 'v1', 'v2' => 'v2'],
            $property->getValues(),
        );

        $property = $properties->current();
        self::assertInstanceOf(OptionsPropertySubgroup::class, $property);

        self::assertInstanceOf(
            RadioPropertyItem::class,
            $property->getSubgroupHeader(),
        );

        $structureOptions = $generalOptionsArray->current();
        $generalOptionsArray->next();

        self::assertInstanceOf(OptionsPropertyMainGroup::class, $structureOptions);

        $properties = $structureOptions->getProperties();

        $property = $properties->current();
        $properties->next();

        self::assertInstanceOf(OptionsPropertySubgroup::class, $property);

        self::assertInstanceOf(
            MessageOnlyPropertyItem::class,
            $property->getSubgroupHeader(),
        );

        $leaves = $property->getProperties();

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(BoolPropertyItem::class, $leaf);

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(BoolPropertyItem::class, $leaf);

        self::assertSame(
            'Add <code>DROP TABLE / VIEW / PROCEDURE / FUNCTION / EVENT</code><code> / TRIGGER</code> statement',
            $leaf->getText(),
        );

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(OptionsPropertySubgroup::class, $leaf);

        self::assertCount(
            2,
            $leaf->getProperties(),
        );

        self::assertInstanceOf(
            BoolPropertyItem::class,
            $leaf->getSubgroupHeader(),
        );

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(OptionsPropertySubgroup::class, $leaf);

        self::assertCount(
            3,
            $leaf->getProperties(),
        );

        self::assertInstanceOf(
            BoolPropertyItem::class,
            $leaf->getSubgroupHeader(),
        );

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(BoolPropertyItem::class, $leaf);

        $leaf = $leaves->current();
        $leaves->next();
        self::assertInstanceOf(BoolPropertyItem::class, $leaf);

        $property = $properties->current();
        self::assertInstanceOf(BoolPropertyItem::class, $property);

        $dataOptions = $generalOptionsArray->current();
        self::assertInstanceOf(OptionsPropertyMainGroup::class, $dataOptions);

        $properties = $dataOptions->getProperties();

        self::assertCount(7, $properties);

        $properties->next();

        $property = $properties->current();
        self::assertInstanceOf(OptionsPropertyGroup::class, $property);

        self::assertCount(
            2,
            $property->getProperties(),
        );
    }

    public function testExportRoutines(): void
    {
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_drop_table' => 'On',
                'sql_procedure_function' => 'On',
            ]);

        $exportSql = $this->getExportSql();
        $exportSql->setExportOptions($request, new Export());

        $this->expectOutputString(
            "\n" . 'DELIMITER $$' . "\n" . 'DROP PROCEDURE IF EXISTS `test_proc1`$$' . "\n" . 'CREATE PROCEDURE'
                . ' `test_proc1` (`p` INT)   BEGIN END$$' . "\n\n" . 'DROP PROCEDURE IF EXISTS'
                . ' `test_proc2`$$' . "\n" . 'CREATE PROCEDURE `test_proc2` (`p` INT)   BEGIN END$$' . "\n\n" . 'DROP'
                . ' FUNCTION IF EXISTS `test_func`$$' . "\n" . 'CREATE FUNCTION'
                . ' `test_func` (`p` INT) RETURNS INT(11)  BEGIN END$$' . "\n\n" . 'DELIMITER ;' . "\n",
        );

        $exportSql->exportRoutines('test_db');
    }

    public function testExportComment(): void
    {
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_include_comments' => 'On']);

        $exportSql = $this->getExportSql();
        $exportSql->setExportOptions($request, new Export());

        $method = new ReflectionMethod(ExportSql::class, 'exportComment');

        self::assertSame(
            '--' . "\n",
            $method->invoke($exportSql, ''),
        );

        self::assertSame(
            '-- Comment' . "\n",
            $method->invoke($exportSql, 'Comment'),
        );

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/');
        $exportSql->setExportOptions($request, new Export());

        self::assertSame(
            '',
            $method->invoke($exportSql, 'Comment'),
        );

        self::assertSame(
            '',
            $method->invoke($exportSql, 'Comment'),
        );
    }

    public function testPossibleCRLF(): void
    {
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_include_comments' => 'On']);

        $exportSql = $this->getExportSql();
        $exportSql->setExportOptions($request, new Export());

        $method = new ReflectionMethod(ExportSql::class, 'possibleCRLF');

        self::assertSame(
            "\n",
            $method->invoke($exportSql, ''),
        );

        self::assertSame(
            "\n",
            $method->invoke($exportSql, 'Comment'),
        );

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/');
        $exportSql->setExportOptions($request, new Export());

        self::assertSame(
            '',
            $method->invoke($exportSql, 'Comment'),
        );

        self::assertSame(
            '',
            $method->invoke($exportSql, 'Comment'),
        );
    }

    public function testExportFooter(): void
    {
        Current::$charset = 'utf-8';
        ExportSql::$oldTimezone = 'GMT';
        OutputHandler::$asFile = true;

        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('query')
            ->with('SET time_zone = "GMT"');

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_use_transaction' => 'On', 'sql_disable_fk' => 'On', 'sql_utc_time' => 'On']);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        $this->expectOutputString('SET FOREIGN_KEY_CHECKS=1;' . "\n" . 'COMMIT;' . "\n");

        $exportSql->exportFooter();
    }

    public function testExportHeader(): void
    {
        ExportSql::$oldTimezone = 'GMT';
        OutputHandler::$asFile = true;
        Current::$charset = 'utf-8';

        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('tryQuery')
            ->with('SET SQL_MODE=""');

        $dbi->expects(self::once())
            ->method('fetchValue')
            ->with('SELECT @@session.time_zone')
            ->willReturn('old_tz');

        $dbi->expects(self::once())
            ->method('query')
            ->with('SET time_zone = "+00:00"');

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_include_comments' => 'On',
                'sql_header_comment' => "h1C\nh2C",
                'sql_use_transaction' => 'On',
                'sql_disable_fk' => 'On',
                'sql_utc_time' => 'On',
            ]);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportHeader();
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString('h1C', $result);

        self::assertStringContainsString('h2C', $result);

        self::assertStringContainsString("SET FOREIGN_KEY_CHECKS=0;\n", $result);

        self::assertStringContainsString('40101 SET', $result);

        self::assertStringContainsString(
            "SET FOREIGN_KEY_CHECKS=0;\n" .
            "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n" .
            "START TRANSACTION;\n" .
            "SET time_zone = \"+00:00\";\n",
            $result,
        );
    }

    public function testExportDBCreate(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('getDbCollation')
            ->with('db')
            ->willReturn('utf8_general_ci');

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_structure_or_data' => 'structure_and_data',
                'sql_backquotes' => 'true',
                'sql_drop_database' => 'On',
            ]);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportDBCreate('db');
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString("DROP DATABASE IF EXISTS `db`;\n", $result);

        self::assertStringContainsString(
            'CREATE DATABASE IF NOT EXISTS `db` DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci;',
            $result,
        );

        self::assertStringContainsString('USE `db`;', $result);

        // case2: no backquotes
        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('getDbCollation')
            ->with('db')
            ->willReturn('testcollation');

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());
        $exportSql->useSqlBackquotes(false);

        ob_start();
        $exportSql->exportDBCreate('db');
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString("DROP DATABASE IF EXISTS db;\n", $result);

        self::assertStringContainsString(
            'CREATE DATABASE IF NOT EXISTS db DEFAULT CHARACTER SET testcollation;',
            $result,
        );

        self::assertStringContainsString('USE db;', $result);
    }

    public function testExportDBCreateDataOnly(): void
    {
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_backquotes' => 'true',
                'sql_compatibility' => 'NONE',
                'sql_structure_or_data' => 'data',
            ]);

        $dbi = $this->createMock(DatabaseInterface::class);
        $dbi->method('quoteString')
            ->willReturnCallback(static fn (string $string): string => "'" . $string . "'");

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportDBCreate('db');
        $result = ob_get_clean();

        self::assertIsString($result);
        self::assertStringNotContainsString('CREATE DATABASE', $result);
        self::assertStringContainsString('USE `db`;', $result);
    }

    public function testExportDBHeader(): void
    {
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_backquotes' => 'true',
                'sql_include_comments' => 'On',
                'sql_compatibility' => 'MSSQL',
            ]);

        $exportSql = $this->getExportSql();
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportDBHeader('testDB');
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString('&quot;testDB&quot;', $result);

        // case 2
        $exportSql->useSqlBackquotes(false);

        ob_start();
        $exportSql->exportDBHeader('testDB');
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString('testDB', $result);
    }

    public function testExportEvents(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('fetchSingleColumn')
            ->with('SELECT EVENT_NAME FROM information_schema.EVENTS WHERE EVENT_SCHEMA= \'db\'')
            ->willReturn(['f1', 'f2']);

        $dbi->expects(self::exactly(2))
            ->method('fetchValue')
            ->willReturnMap([
                ['SHOW CREATE EVENT `db`.`f1`', 'Create Event', ConnectionType::User, 'f1event'],
                ['SHOW CREATE EVENT `db`.`f2`', 'Create Event', ConnectionType::User, 'f2event'],
            ]);
        $dbi->method('quoteString')
            ->willReturnCallback(static fn (string $string): string => "'" . $string . "'");

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_procedure_function' => 'On']);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportEvents('db');
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString("DELIMITER $$\n", $result);

        self::assertStringContainsString("DELIMITER ;\n", $result);

        self::assertStringContainsString("f1event$$\n", $result);

        self::assertStringContainsString("f2event$$\n", $result);
    }

    public function testExportDBFooter(): void
    {
        $exportSql = $this->getExportSql();
        $exportSql->sqlConstraints = 'SqlConstraints';

        ob_start();
        $exportSql->exportDBFooter('db');
        $result = ob_get_clean();

        self::assertSame('SqlConstraints', $result);
    }

    public function testGetTableDefStandIn(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('getColumns')
            ->with('db', 'view')
            ->willReturn([new Column('cname', 'int', null, false, '', null, '', '', '')]);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_drop_table' => 'On', 'sql_if_not_exists' => 'On']);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        $result = $exportSql->getTableDefStandIn('db', 'view');

        self::assertStringContainsString('DROP VIEW IF EXISTS `view`;', $result);

        self::assertStringContainsString(
            'CREATE TABLE IF NOT EXISTS `view` (' . "\n" . '`cname` int' . "\n" . ');' . "\n",
            $result,
        );
    }

    public function testGetTableDefForView(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);
        $dbi->method('quoteString')
            ->willReturnCallback(static fn (string $string): string => "'" . $string . "'");

        $dbi->expects(self::once())
            ->method('getColumns')
            ->with('db', 'view')
            ->willReturn([
                new Column(
                    'fname',
                    'char',
                    'utf-8',
                    false,
                    '',
                    'a',
                    '',
                    '',
                    'cmt',
                ),
            ]);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_compatibility' => 'MSSQL', 'sql_if_not_exists' => 'On']);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        $method = new ReflectionMethod(ExportSql::class, 'getTableDefForView');
        $result = $method->invoke($exportSql, 'db', 'view');

        self::assertSame(
            "CREATE TABLE `view`(\n" .
            "    `fname` char COLLATE utf-8 NOT NULL DEFAULT 'a' COMMENT 'cmt'\n" .
            ");\n",
            $result,
        );

        // case 2
        $dbi = $this->createMock(DatabaseInterface::class);
        $dbi->method('quoteString')
            ->willReturnCallback(static fn (string $string): string => "'" . $string . "'");

        $dbi->expects(self::once())
            ->method('getColumns')
            ->with('db', 'view')
            ->willReturn([
                new Column(
                    'fname',
                    'char',
                    'utf-8',
                    true,
                    '',
                    null,
                    '',
                    '',
                    'cmt',
                ),
            ]);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_if_not_exists' => 'On']);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        $result = $method->invoke($exportSql, 'db', 'view');

        self::assertSame(
            "CREATE TABLE IF NOT EXISTS `view`(\n" .
            "    `fname` char COLLATE utf-8 DEFAULT NULL COMMENT 'cmt'\n" .
            ");\n",
            $result,
        );
    }

    public function testGetTableDef(): void
    {
        Config::getInstance()->selectedServer['DisableIS'] = true;
        $exportSql = $this->getExportSql();
        $exportSql->sqlConstraints = null;

        ExportSql::$noConstraintsComments = false;

        $createTableStatement = <<<'SQL'
            CREATE TABLE `table` (
                `payment_id` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
                `customer_id` smallint(5) unsigned NOT NULL,
                `staff_id` tinyint(3) unsigned NOT NULL,
                `rental_id` int(11) DEFAULT NULL,
                `amount` decimal(5,2) NOT NULL,
                `payment_date` datetime NOT NULL,
                `last_update` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`payment_id`),
                KEY `idx_fk_staff_id` (`staff_id`),
                KEY `idx_fk_customer_id` (`customer_id`),
                KEY `fk_payment_rental` (`rental_id`),
                CONSTRAINT `fk_payment_customer`
                    FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON UPDATE CASCADE,
                CONSTRAINT `fk_payment_rental`
                    FOREIGN KEY (`rental_id`) REFERENCES `rental` (`rental_id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk_payment_staff`
                    FOREIGN KEY (`staff_id`) REFERENCES `staff` (`staff_id`) ON UPDATE CASCADE
            ) ENGINE=InnoDB AUTO_INCREMENT=16050 DEFAULT CHARSET=utf8
            SQL;

        $dbiDummy = $this->createDbiDummy();
        // phpcs:disable Generic.Files.LineLength.TooLong
        $dbiDummy->addResult(
            'SHOW TABLE STATUS FROM `db` WHERE `Name` = \'table\'',
            [['table', 'InnoDB', '10', 'Dynamic', '3', '5461', '16384', '0', '0', '0', '1', '2000-01-01 10:00:00', '2000-01-02 12:00:00', '2000-01-02 13:00:00', 'utf8mb4_general_ci', null, '', '', '0', 'N']],
            ['Name', 'Engine', 'Version', 'Row_format', 'Rows', 'Avg_row_length', 'Data_length', 'Max_data_length', 'Index_length', 'Data_free', 'Auto_increment', 'Create_time', 'Update_time', 'Check_time', 'Collation', 'Checksum', 'Create_options', 'Comment', 'Max_index_length', 'Temporary'],
        );
        // phpcs:enable
        $dbiDummy->addResult('USE `db`', true);
        $dbiDummy->addResult(
            'SHOW CREATE TABLE `db`.`table`',
            [['table', $createTableStatement]],
            ['Table', 'Create Table'],
        );

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_relation' => 'On',
                'sql_backquotes' => 'true',
                'sql_dates' => 'On',
                'sql_include_comments' => 'On',
                'sql_compatibility' => 'MSSQL',
                'sql_drop_table' => 'On',
            ]);

        $exportSql = $this->getExportSql($this->createDatabaseInterface($dbiDummy));
        $exportSql->setExportOptions($request, new Export());

        $result = $exportSql->getTableDef('db', 'table', true, false);

        $dbiDummy->assertAllQueriesConsumed();
        self::assertStringContainsString('-- Creation: Jan 01, 2000 at 10:00 AM', $result);
        self::assertStringContainsString('-- Last update: Jan 02, 2000 at 12:00 PM', $result);
        self::assertStringContainsString('-- Last check: Jan 02, 2000 at 01:00 PM', $result);
        self::assertStringContainsString('DROP TABLE IF EXISTS `table`;', $result);
        self::assertStringContainsString('CREATE TABLE `table`', $result);
        self::assertIsString($exportSql->sqlConstraints);
        self::assertStringContainsString('-- Constraints for dumped tables', $exportSql->sqlConstraints);
        self::assertStringContainsString('-- Constraints for table "table"', $exportSql->sqlConstraints);
        self::assertStringContainsString('ALTER TABLE "table"', $exportSql->sqlConstraints);
        self::assertStringContainsString('ADD CONSTRAINT', $exportSql->sqlConstraints);
        self::assertStringContainsString('ALTER TABLE "table"', $exportSql->sqlConstraintsQuery);
        self::assertStringContainsString('ADD CONSTRAINT', $exportSql->sqlConstraintsQuery);
    }

    public function testGetTableDefWithError(): void
    {
        Config::getInstance()->selectedServer['DisableIS'] = true;
        ExportSql::$noConstraintsComments = false;

        $dbiDummy = $this->createDbiDummy();
        $dbiDummy->addResult(
            'SHOW TABLE STATUS FROM `db` WHERE `Name` = \'table\'',
            [
                [
                    'table',
                    'InnoDB',
                    '10',
                    'Dynamic',
                    '109',
                    '150',
                    '16384',
                    '0',
                    '0',
                    '0',
                    '110',
                    '2011-12-13 14:15:16',
                    null,
                    null,
                    'utf8mb4_general_ci',
                    null,
                    '',
                    '',
                    '0',
                    'N',
                ],
            ],
            [
                'Name',
                'Engine',
                'Version',
                'Row_format',
                'Rows',
                'Avg_row_length',
                'Data_length',
                'Max_data_length',
                'Index_length',
                'Data_free',
                'Auto_increment',
                'Create_time',
                'Update_time',
                'Check_time',
                'Collation',
                'Checksum',
                'Create_options',
                'Comment',
                'Max_index_length',
                'Temporary',
            ],
        );
        $dbiDummy->addResult('USE `db`', true);
        $dbiDummy->addResult('SHOW CREATE TABLE `db`.`table`', []);
        $dbiDummy->addErrorCode('error occurred');

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_include_comments' => 'On', 'sql_drop_table' => 'On']);

        $exportSql = $this->getExportSql($this->createDatabaseInterface($dbiDummy));
        $exportSql->sqlConstraints = null;

        $exportSql->setExportOptions($request, new Export());

        $this->expectException(ExportException::class);
        $this->expectExceptionMessage('Error reading structure for table db.table: error occurred');

        $exportSql->getTableDef('db', 'table', true, false);

        $dbiDummy->assertAllQueriesConsumed();
        $dbiDummy->assertAllErrorCodesConsumed();
    }

    public function testGetTableComments(): void
    {
        $relationParameters = RelationParameters::fromArray([
            RelationParameters::REL_WORK => true,
            RelationParameters::COMM_WORK => true,
            RelationParameters::MIME_WORK => true,
            RelationParameters::DATABASE => 'database',
            RelationParameters::RELATION => 'rel',
            RelationParameters::COLUMN_INFO => 'col',
        ]);
        (new ReflectionProperty(Relation::class, 'cache'))->setValue(null, $relationParameters);

        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::exactly(2))
            ->method('fetchResult')
            ->willReturn(
                ['fieldname' => ['values' => 'test-', 'transformation' => 'testfoo', 'mimetype' => 'test<']],
                ['foo' => ['foreign_table' => 'ftable', 'foreign_field' => 'ffield']],
            );

        $exportSql = $this->getExportSql($dbi);
        $exportSql->useSqlBackquotes(false);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_relation' => 'On', 'sql_mime' => 'On', 'sql_include_comments' => 'On']);

        $exportSql->setExportOptions($request, new Export());

        $method = new ReflectionMethod(ExportSql::class, 'getTableComments');
        $result = $method->invoke($exportSql, 'db', '');

        self::assertStringContainsString(
            '-- MEDIA TYPES FOR TABLE :' . "\n"
            . '--   fieldname' . "\n"
            . '--       Test<',
            $result,
        );

        self::assertStringContainsString(
            '-- RELATIONSHIPS FOR TABLE :' . "\n"
            . '--   foo' . "\n"
            . '--       ftable -> ffield',
            $result,
        );
    }

    public function testExportStructure(): void
    {
        Config::getInstance()->selectedServer['DisableIS'] = true;

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_backquotes' => 'true',
                'sql_include_comments' => 'On',
                'sql_compatibility' => 'MSSQL',
                'sql_create_table' => 'On',
                'sql_create_view' => 'On',
                'sql_create_trigger' => 'On',
            ]);

        $exportSql = $this->getExportSql();
        $exportSql->setExportOptions($request, new Export());

        // case 1
        ob_start();
        $exportSql->exportStructure('test_db', 'test_table', 'create_table');
        $result = ob_get_clean();

        self::assertIsString($result);
        self::assertStringContainsString('-- Table structure for table &quot;test_table&quot;', $result);
        self::assertStringContainsString('CREATE TABLE `test_table`', $result);

        // case 2
        $exportSql->useSqlBackquotes(false);

        ob_start();
        $exportSql->exportStructure('test_db', 'test_table', 'triggers');
        $result = ob_get_clean();

        self::assertIsString($result);
        self::assertStringContainsString('-- Triggers test_table', $result);
        self::assertStringContainsString(
            "CREATE TRIGGER `test_trigger` AFTER INSERT ON `test_table` FOR EACH ROW BEGIN END\n$$",
            $result,
        );

        // case 3
        $exportSql = $this->getExportSql(exportType: ExportType::Raw);
        $exportSql->setExportOptions($request, new Export());
        $exportSql->useSqlBackquotes(false);

        ob_start();
        $exportSql->exportStructure('test_db', 'test_table', 'create_view');
        $result = ob_get_clean();

        $sqlViews = (new ReflectionProperty(ExportSql::class, 'sqlViews'))->getValue($exportSql);

        self::assertSame('', $result);
        self::assertIsString($sqlViews);
        self::assertStringContainsString('-- Structure for view test_table', $sqlViews);
        self::assertStringContainsString('DROP TABLE IF EXISTS `test_table`;', $sqlViews);
        self::assertStringContainsString('CREATE TABLE `test_table`', $sqlViews);

        // case 4
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(
                ['sql_include_comments' => 'On', 'sql_views_as_tables' => 'On', 'sql_create_view' => 'On'],
            );

        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportStructure('test_db', 'test_table', 'create_view');
        $result = ob_get_clean();

        self::assertIsString($result);
        self::assertStringContainsString('-- Structure for view test_table exported as a table', $result);
        self::assertStringContainsString('DROP TABLE IF EXISTS `test_table`;', $result);
        self::assertStringContainsString('CREATE TABLE`test_table`', $result);

        // case 5
        ob_start();
        $exportSql->exportStructure('test_db', 'test_table', 'stand_in');
        $result = ob_get_clean();

        self::assertIsString($result);
        self::assertStringContainsString('-- Stand-in structure for view test_table', $result);
        self::assertStringContainsString('CREATE TABLE `test_table`', $result);
    }

    public function testExportData(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);

        $fields = [
            FieldHelper::fromArray([
                'type' => MYSQLI_TYPE_LONG,
                'name' => 'name',
                'length' => 2,
            ]),
            FieldHelper::fromArray([
                'type' => -1,
                'flags' => MYSQLI_NUM_FLAG,
                'name' => 'name',
                'length' => 2,
            ]),
            FieldHelper::fromArray([
                'type' => MYSQLI_TYPE_STRING,
                'name' => 'name',
                'length' => 2,
                'charsetnr' => 63,
            ]),
            FieldHelper::fromArray([
                'type' => MYSQLI_TYPE_STRING,
                'name' => 'name',
                'length' => 2,
                'charsetnr' => 63,
            ]),
            FieldHelper::fromArray([
                'type' => MYSQLI_TYPE_BLOB,
                'name' => 'name',
                'length' => 2,
                'charsetnr' => 63,
            ]),
        ];

        $resultStub = $this->createMock(DummyResult::class);

        $dbi->expects(self::once())
            ->method('getFieldsMeta')
            ->with($resultStub)
            ->willReturn($fields);

        $dbi->expects(self::once())
            ->method('tryQuery')
            ->with('SELECT a FROM b WHERE 1', ConnectionType::User, DatabaseInterface::QUERY_UNBUFFERED)
            ->willReturn($resultStub);

        $resultStub->expects(self::once())
            ->method('numFields')
            ->willReturn(5);

        $resultStub->expects(self::exactly(2))
            ->method('fetchRow')
            ->willReturn([null, 'test', '10', '6', "\x00\x0a\x0d\x1a"], []);
        $dbi->method('quoteString')
            ->willReturnCallback(static fn (string $string): string => "'" . $string . "'");

        $tableObj = $this->createMock(Table::class);
        $tableObj->expects(self::once())
            ->method('isMerge')
            ->willReturn(false);
        $tableObj->expects(self::once())
            ->method('isView')
            ->willReturn(false);

        $dbi->method('getTable')->willReturn($tableObj);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_backquotes' => 'true',
                'sql_compatibility' => 'MSSQL',
                'sql_truncate' => 'On',
                'sql_delayed' => 'On',
                'sql_ignore' => 'On',
                'sql_hex_for_binary' => 'On',
            ]);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportData('db', 'table', 'SELECT a FROM b WHERE 1');
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString('TRUNCATE TABLE &quot;table&quot;;', $result);

        self::assertStringContainsString('SET IDENTITY_INSERT &quot;table&quot; ON ;', $result);

        self::assertStringContainsString(
            'INSERT DELAYED IGNORE INTO &quot;table&quot; (&quot;name&quot;, ' .
            '&quot;name&quot;, &quot;name&quot;, &quot;name&quot;, ' .
            '&quot;name&quot;) VALUES',
            $result,
        );

        self::assertStringContainsString('(NULL, \'test\', 0x3130, 0x36, 0x000a0d1a);', $result);

        self::assertStringContainsString('SET IDENTITY_INSERT &quot;table&quot; OFF;', $result);
    }

    public function testExportDataWithUpdate(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);

        $fields = [
            FieldHelper::fromArray([
                'type' => MYSQLI_TYPE_FLOAT,
                'flags' => MYSQLI_PRI_KEY_FLAG,
                'name' => 'name',
                'orgname' => 'pma',
                'table' => 'tbl',
                'orgtable' => 'tbl',
                'length' => 2,
            ]),
            FieldHelper::fromArray([
                'type' => MYSQLI_TYPE_FLOAT,
                'flags' => MYSQLI_UNIQUE_KEY_FLAG,
                'name' => 'name',
                'orgname' => 'pma',
                'table' => 'tbl',
                'orgtable' => 'tbl',
                'length' => 2,
            ]),
        ];

        $resultStub = $this->createMock(DummyResult::class);

        $dbi->expects(self::once())
            ->method('getFieldsMeta')
            ->with($resultStub)
            ->willReturn($fields);

        $dbi->expects(self::once())
            ->method('tryQuery')
            ->with('SELECT a FROM b WHERE 1', ConnectionType::User, DatabaseInterface::QUERY_UNBUFFERED)
            ->willReturn($resultStub);

        $resultStub->expects(self::once())
            ->method('numFields')
            ->willReturn(2);

        $resultStub->expects(self::exactly(2))
            ->method('fetchRow')
            ->willReturn([null, null], []);

        $tableObj = $this->createMock(Table::class);
        $tableObj->expects(self::once())
            ->method('isMerge')
            ->willReturn(false);
        $tableObj->expects(self::once())
            ->method('isView')
            ->willReturn(false);

        $dbi->method('getTable')->willReturn($tableObj);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_backquotes' => 'true',
                'sql_compatibility' => 'MSSQL',
                'sql_type' => 'UPDATE',
                'sql_ignore' => 'On',
            ]);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportData('db', 'table', 'SELECT a FROM b WHERE 1');
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString(
            'UPDATE IGNORE &quot;table&quot; SET &quot;name&quot; = NULL,' .
            '&quot;name&quot; = NULL WHERE CONCAT(`tbl`.`pma`) IS NULL;',
            $result,
        );
    }

    public function testExportDataWithEmptyGeometry(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);

        $fields = [
            FieldHelper::fromArray([
                'type' => MYSQLI_TYPE_GEOMETRY,
                'name' => 'geom',
                'orgname' => 'geom',
                'table' => 'table',
                'orgtable' => 'table',
                'length' => 0,
            ]),
        ];

        $resultStub = $this->createMock(DummyResult::class);

        $dbi->expects(self::once())
            ->method('getFieldsMeta')
            ->with($resultStub)
            ->willReturn($fields);

        $dbi->expects(self::once())
            ->method('tryQuery')
            ->with('SELECT geom FROM test_table', ConnectionType::User, DatabaseInterface::QUERY_UNBUFFERED)
            ->willReturn($resultStub);

        $resultStub->expects(self::once())
            ->method('numFields')
            ->willReturn(1);

        $resultStub->expects(self::exactly(2))
            ->method('fetchRow')
            ->willReturn([''], []);

        $tableObj = $this->createMock(Table::class);
        $tableObj->expects(self::once())
            ->method('isMerge')
            ->willReturn(false);
        $tableObj->expects(self::once())
            ->method('isView')
            ->willReturn(false);

        $dbi->method('getTable')->willReturn($tableObj);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_backquotes' => 'true']);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportData('test_db', 'test_table', 'SELECT geom FROM test_table');
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString("INSERT INTO `test_table` (`geom`) VALUES\n('');", $result);
    }

    public function testExportDataWithGeneratedColumns(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);

        $fields = [
            FieldHelper::fromArray([
                'type' => MYSQLI_TYPE_LONG,
                'flags' => MYSQLI_NUM_FLAG,
                'name' => 'id',
                'orgname' => 'id',
                'table' => 'table',
                'orgtable' => 'table',
                'length' => 11,
            ]),
            FieldHelper::fromArray([
                'type' => MYSQLI_TYPE_LONG,
                'flags' => MYSQLI_NUM_FLAG,
                'name' => 'virt',
                'orgname' => 'virt',
                'table' => 'table',
                'orgtable' => 'table',
                'length' => 1,
            ]),
        ];

        $resultStub = $this->createMock(DummyResult::class);

        $dbi->expects(self::once())
            ->method('getFieldsMeta')
            ->with($resultStub)
            ->willReturn($fields);

        $dbi->expects(self::once())
            ->method('tryQuery')
            ->with('SELECT * FROM `table`', ConnectionType::User, DatabaseInterface::QUERY_UNBUFFERED)
            ->willReturn($resultStub);

        $resultStub->expects(self::once())
            ->method('numFields')
            ->willReturn(2);

        $resultStub->expects(self::exactly(2))
            ->method('fetchRow')
            ->willReturn(['1', '2'], []);

        $tableObj = $this->createMock(Table::class);
        $tableObj->expects(self::once())
            ->method('isMerge')
            ->willReturn(false);
        $tableObj->expects(self::once())
            ->method('isView')
            ->willReturn(false);
        $tableObj->expects(self::once())
            ->method('getNonGeneratedColumns')
            ->with(false)
            ->willReturn(['id']);

        $dbi->method('getTable')->willReturn($tableObj);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody([
                'sql_backquotes' => 'true',
                'sql_compatibility' => 'NONE',
                'sql_type' => 'INSERT',
                'sql_insert_syntax' => 'both',
            ]);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportData('db', 'table', 'SELECT * FROM `table`');
        $result = ob_get_clean();

        self::assertIsString($result);
        self::assertStringContainsString('INSERT INTO `table` (`id`) VALUES' . "\n" . '(1);', $result);
    }

    public function testExportDataWithIsView(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);

        $tableObj = $this->createMock(Table::class);
        $tableObj->expects(self::once())
            ->method('isMerge')
            ->willReturn(false);
        $tableObj->expects(self::once())
            ->method('isView')
            ->willReturn(true);

        $dbi->method('getTable')->willReturn($tableObj);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_backquotes' => 'true', 'sql_include_comments' => 'On']);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        ob_start();
        $exportSql->exportData('db', 'tbl', 'SELECT');
        $result = ob_get_clean();

        self::assertIsString($result);

        self::assertStringContainsString("-- VIEW `tbl`\n", $result);

        self::assertStringContainsString("-- Data: None\n", $result);
    }

    public function testExportDataWithError(): void
    {
        $dbi = $this->createMock(DatabaseInterface::class);

        $dbi->expects(self::once())
            ->method('getError')
            ->willReturn('err');

        $tableObj = $this->createMock(Table::class);
        $tableObj->expects(self::once())
            ->method('isMerge')
            ->willReturn(false);
        $tableObj->expects(self::once())
            ->method('isView')
            ->willReturn(false);

        $dbi->method('getTable')->willReturn($tableObj);

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')
            ->withParsedBody(['sql_include_comments' => 'On']);

        $exportSql = $this->getExportSql($dbi);
        $exportSql->setExportOptions($request, new Export());

        $this->expectException(ExportException::class);
        $this->expectExceptionMessage('Error reading data for table db.table: err');

        $exportSql->exportData('db', 'table', 'SELECT');
    }

    public function testMakeCreateTableMSSQLCompatible(): void
    {
        $query = "CREATE TABLE IF NOT EXISTS (\" date DEFAULT NULL,\n"
            . "\" date DEFAULT NULL\n\" date NOT NULL,\n\" date NOT NULL\n,"
            . " \" date NOT NULL DEFAULT 'asd',"
            . " ) unsigned NOT NULL\n, ) unsigned NOT NULL,\n"
            . " ) unsigned DEFAULT NULL\n, ) unsigned DEFAULT NULL,\n"
            . " ) unsigned NOT NULL DEFAULT 'dsa',\n"
            . " \" int(10) DEFAULT NULL,\n"
            . " \" tinyint(0) DEFAULT NULL\n"
            . " \" smallint(10) NOT NULL,\n"
            . " \" bigint(0) NOT NULL\n"
            . " \" bigint(0) NOT NULL DEFAULT '12'\n"
            . " \" float(22,2,) DEFAULT NULL,\n"
            . " \" double DEFAULT NULL\n"
            . " \" float(22,2,) NOT NULL,\n"
            . " \" double NOT NULL\n"
            . " \" double NOT NULL DEFAULT '213'\n";

        $method = new ReflectionMethod(ExportSql::class, 'makeCreateTableMSSQLCompatible');
        $exportSql = $this->getExportSql();
        $result = $method->invoke($exportSql, $query);

        self::assertSame(
            "CREATE TABLE (\" datetime DEFAULT NULL,\n" .
            "\" datetime DEFAULT NULL\n" .
            "\" datetime NOT NULL,\n" .
            "\" datetime NOT NULL\n" .
            ", \" datetime NOT NULL DEFAULT 'asd', ) NOT NULL\n" .
            ", ) NOT NULL,\n" .
            " ) DEFAULT NULL\n" .
            ", ) DEFAULT NULL,\n" .
            " ) NOT NULL DEFAULT 'dsa',\n" .
            " \" int DEFAULT NULL,\n" .
            " \" tinyint DEFAULT NULL\n" .
            " \" smallint NOT NULL,\n" .
            " \" bigint NOT NULL\n" .
            " \" bigint NOT NULL DEFAULT '12'\n" .
            " \" float DEFAULT NULL,\n" .
            " \" float DEFAULT NULL\n" .
            " \" float NOT NULL,\n" .
            " \" float NOT NULL\n" .
            " \" float NOT NULL DEFAULT '213'\n",
            $result,
        );
    }

    public function testInitAlias(): void
    {
        $aliases = [
            'a' => [
                'alias' => 'aliastest',
                'tables' => ['foo' => ['alias' => 'qwerty'], 'bar' => ['alias' => 'f']],
            ],
        ];
        $db = 'a';
        $table = '';

        $exportSql = $this->getExportSql();
        $table = $exportSql->getTableAlias($aliases, $db, $table);
        $db = $exportSql->getDbAlias($aliases, $db);
        self::assertSame('aliastest', $db);
        self::assertSame('', $table);

        $db = 'foo';
        $table = 'qwerty';

        $table = $exportSql->getTableAlias($aliases, $db, $table);
        $db = $exportSql->getDbAlias($aliases, $db);
        self::assertSame('foo', $db);
        self::assertSame('qwerty', $table);

        $db = 'a';
        $table = 'foo';

        $table = $exportSql->getTableAlias($aliases, $db, $table);
        $db = $exportSql->getDbAlias($aliases, $db);
        self::assertSame('aliastest', $db);
        self::assertSame('qwerty', $table);
    }

    public function testGetAlias(): void
    {
        $aliases = [
            'a' => [
                'alias' => 'aliastest',
                'tables' => [
                    'foo' => ['alias' => 'qwerty', 'columns' => ['baz' => 'p', 'pqr' => 'pphymdain']],
                    'bar' => ['alias' => 'f', 'columns' => ['xy' => 'n']],
                ],
            ],
        ];

        $exportSql = $this->getExportSql();

        self::assertSame(
            'f',
            $exportSql->getAlias($aliases, 'bar'),
        );

        self::assertSame(
            'aliastest',
            $exportSql->getAlias($aliases, 'a'),
        );

        self::assertSame(
            'pphymdain',
            $exportSql->getAlias($aliases, 'pqr'),
        );

        self::assertSame(
            '',
            $exportSql->getAlias($aliases, 'abc'),
        );
    }

    public function testReplaceWithAlias(): void
    {
        $aliases = [
            'a' => [
                'alias' => 'aliastest',
                'tables' => [
                    'foo' => ['alias' => 'bartest', 'columns' => ['baz' => 'p', 'pqr' => 'pphymdain']],
                    'bar' => ['alias' => 'f', 'columns' => ['xy' => 'n']],
                ],
            ],
        ];

        $db = 'a';
        $sqlQuery = "CREATE TABLE IF NOT EXISTS foo (\n"
            . "baz tinyint(3) unsigned NOT NULL COMMENT 'Primary Key',\n"
            . 'xyz varchar(255) COLLATE latin1_general_ci NOT NULL '
            . "COMMENT 'xyz',\n"
            . 'pqr varchar(10) COLLATE latin1_general_ci NOT NULL '
            . "COMMENT 'pqr',\n"
            . 'CONSTRAINT fk_om_dept FOREIGN KEY (baz) '
            . "REFERENCES dept_master (baz)\n"
            . ') ENGINE=InnoDB  DEFAULT CHARSET=latin1 COLLATE='
            . "latin1_general_ci COMMENT='List' AUTO_INCREMENT=5";
        $flag = false;

        $exportSql = $this->getExportSql();
        $result = $exportSql->replaceWithAliases('', $sqlQuery, $aliases, $db, $flag);

        self::assertSame(
            "CREATE TABLE IF NOT EXISTS `bartest` (\n" .
            "  `p` tinyint(3) UNSIGNED NOT NULL COMMENT 'Primary Key',\n" .
            "  `xyz` varchar(255) COLLATE latin1_general_ci NOT NULL COMMENT 'xyz',\n" .
            "  `pphymdain` varchar(10) COLLATE latin1_general_ci NOT NULL COMMENT 'pqr',\n" .
            "  CONSTRAINT `fk_om_dept` FOREIGN KEY (`p`) REFERENCES dept_master (`baz`)\n" .
            ") ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci COMMENT='List'",
            $result,
        );

        $flag = false;
        $result = $exportSql->replaceWithAliases('', $sqlQuery, [], '', $flag);

        self::assertSame(
            "CREATE TABLE IF NOT EXISTS foo (\n" .
            "  `baz` tinyint(3) UNSIGNED NOT NULL COMMENT 'Primary Key',\n" .
            "  `xyz` varchar(255) COLLATE latin1_general_ci NOT NULL COMMENT 'xyz',\n" .
            "  `pqr` varchar(10) COLLATE latin1_general_ci NOT NULL COMMENT 'pqr',\n" .
            "  CONSTRAINT `fk_om_dept` FOREIGN KEY (`baz`) REFERENCES dept_master (`baz`)\n" .
            ") ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_general_ci COMMENT='List'",
            $result,
        );

        $sqlQuery = 'CREATE TRIGGER `BEFORE_bar_INSERT` '
            . 'BEFORE INSERT ON `bar` '
            . 'FOR EACH ROW BEGIN '
            . 'SET @cnt=(SELECT count(*) FROM bar WHERE '
            . 'xy=NEW.xy AND id=NEW.id AND '
            . 'abc=NEW.xy LIMIT 1); '
            . 'IF @cnt<>0 THEN '
            . 'SET NEW.xy=1; '
            . 'END IF; END';
        $flag = false;
        $result = $exportSql->replaceWithAliases('$$', $sqlQuery, $aliases, $db, $flag);

        self::assertSame(
            'CREATE TRIGGER `BEFORE_bar_INSERT` BEFORE INSERT ON `f` FOR EACH ROW BEGIN ' .
            'SET @cnt=(SELECT count(*) FROM `f` WHERE `n`=NEW.`n` AND id=NEW.id AND abc=NEW.`n` LIMIT 1); ' .
            'IF @cnt<>0 THEN ' .
            'SET NEW.`n`=1; ' .
            'END IF; ' .
            'END',
            $result,
        );

        $sqlQuery = <<<'SQL'
            CREATE FUNCTION `HTML_UnEncode`(`x` TEXT CHARSET utf8) RETURNS text CHARSET utf8
            BEGIN

            DECLARE TextString TEXT ;
            SET TextString = x ;

            #quotation mark
            IF INSTR( x , '&quot;' )
            THEN SET TextString = REPLACE(TextString, '&quot;','"') ;
            END IF ;

            #apostrophe
            IF INSTR( x , '&apos;' )
            THEN SET TextString = REPLACE(TextString, '&apos;','"') ;
            END IF ;

            RETURN TextString ;

            END
            SQL;

        $flag = false;
        $result = $exportSql->replaceWithAliases('$$', $sqlQuery, $aliases, $db, $flag);

        $expectedQuery = <<<'SQL'
            CREATE FUNCTION `HTML_UnEncode` (`x` TEXT CHARSET utf8) RETURNS TEXT CHARSET utf8  BEGIN

            DECLARE TextString TEXT ;
            SET TextString = x ;

            #quotation mark
            IF INSTR( x , '&quot;' )
            THEN SET TextString = REPLACE(TextString, '&quot;','"') ;
            END IF ;

            #apostrophe
            IF INSTR( x , '&apos;' )
            THEN SET TextString = REPLACE(TextString, '&apos;','"') ;
            END IF ;

            RETURN TextString ;

            END
            SQL;

        self::assertSame($expectedQuery, $result);
    }

    private function getExportSql(
        DatabaseInterface|null $dbi = null,
        ExportType $exportType = ExportType::Table,
    ): ExportSql {
        $dbi ??= $this->createDatabaseInterface();
        $config = new Config();
        $relation = new Relation($dbi, $config);

        return new ExportSql(
            $relation,
            new OutputHandler(),
            new Transformations($dbi, $relation),
            $dbi,
            $config,
            $exportType,
        );
    }
}
