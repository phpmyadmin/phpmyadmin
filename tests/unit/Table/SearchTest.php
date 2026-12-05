<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Table;

use PhpMyAdmin\Http\Factory\ServerRequestFactory;
use PhpMyAdmin\Table\Search;
use PhpMyAdmin\Tests\AbstractTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Search::class)]
final class SearchTest extends AbstractTestCase
{
    public function testBuildSqlQuery(): void
    {
        $search = new Search($this->createDatabaseInterface());
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/');
        $postParams = [
            'distinct' => 'on',
            'zoom_submit' => 'Go',
            'table' => 'PMA',
            'orderByColumn' => 'name',
            'order' => 'asc',
            'customWhereClause' => "name='pma'",
        ];

        self::assertSame(
            'SELECT DISTINCT * FROM `PMA` WHERE name=\'pma\' ORDER BY `name` ASC',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = [
            'distinct' => 'on',
            'zoom_submit' => 'Go',
            'table' => 'PMA',
            'orderByColumn' => 'name',
            'order' => 'asc',
        ];

        self::assertSame(
            'SELECT DISTINCT * FROM `PMA` ORDER BY `name` ASC',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = [
            'distinct' => 'on',
            'zoom_submit' => 'Go',
            'table' => 'PMA',
            'orderByColumn' => 'name',
            'order' => 'asc',
            'criteriaValues' => ['value1', 'value2', 'value3', 'value4', 'value5', 'value6', 'value7,value8'],
            'criteriaColumnNames' => ['name', 'id', 'index', 'index2', 'index3', 'index4', 'index5'],
            'criteriaColumnTypes' => ['varchar', 'int', 'enum', 'type1', 'type2', 'type3', 'type4'],
            'criteriaColumnCollations' => ['char1', 'char2', 'char3', 'char4', 'char5', 'char6', 'char7'],
            'criteriaColumnOperators' => ['!=', '>', 'IS NULL', 'LIKE %...%', 'REGEXP ^...$', 'IN (...)', 'BETWEEN'],
        ];

        $expected = 'SELECT DISTINCT * FROM `PMA` WHERE `name` != \'value1\''
            . ' AND `id` > value2 AND `index` IS NULL AND `index2` LIKE \'%value4%\''
            . ' AND `index3` REGEXP ^value5$ AND `index4` IN (value6) AND `index5`'
            . ' BETWEEN value7 AND value8 ORDER BY `name` ASC';
        self::assertSame(
            $expected,
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );
    }

    public function testBuildSqlQueryWithWhereClause(): void
    {
        $search = new Search($this->createDatabaseInterface());

        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/');
        $postParams = ['zoom_submit' => 'Go', 'table' => 'PMA'];

        self::assertSame(
            'SELECT * FROM `PMA`',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = ['zoom_submit' => 'Go', 'table' => 'PMA', 'customWhereClause' => '`table` = \'WhereClause\''];

        self::assertSame(
            'SELECT * FROM `PMA` WHERE `table` = \'WhereClause\'',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = [
            'zoom_submit' => 'Go',
            'table' => 'PMA',
            'criteriaColumnNames' => ['b', 'a', 'c', 'd', 'e', 'f'],
            'criteriaColumnOperators' => ['<=', '=', 'IS NULL', 'IS NOT NULL', '= \'\'', '!= \'\''],
            'criteriaValues' => ['10', '2', '', '', '', ''],
            'criteriaColumnTypes' => ['int(11)', 'int(11)', 'int(11)', 'int(11)', 'varchar', 'varchar'],
        ];

        $expected = 'SELECT * FROM `PMA` WHERE `b` <= 10'
            . ' AND `a` = 2 AND `c` IS NULL AND `d` IS NOT NULL AND `e` = \'\' AND `f` != \'\'';

        self::assertSame($expected, $search->buildSqlQuery($request->withParsedBody($postParams)));
    }

    public function testBuildSqlQueryWithWhereClauseGeom(): void
    {
        $search = new Search($this->createDatabaseInterface());
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/');
        $postParams = ['zoom_submit' => 'Go', 'table' => 'PMA'];

        self::assertSame(
            'SELECT * FROM `PMA`',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = ['zoom_submit' => 'Go', 'table' => 'PMA', 'customWhereClause' => '`table` = \'WhereClause\''];

        self::assertSame(
            'SELECT * FROM `PMA` WHERE `table` = \'WhereClause\'',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = [
            'zoom_submit' => 'Go',
            'table' => 'PMA',
            'criteriaColumnNames' => ['b'],
            'criteriaColumnOperators' => ['='],
            'geom_func' => ['Dimension'],
            'criteriaValues' => ['1'],
            'criteriaColumnTypes' => ['geometry'],
        ];

        self::assertSame(
            'SELECT * FROM `PMA` WHERE Dimension(`b`) = \'1\'',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );
    }

    public function testBuildSqlQueryWithWhereClauseEnum(): void
    {
        $search = new Search($this->createDatabaseInterface());
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/');
        $postParams = ['zoom_submit' => 'Go', 'table' => 'PMA'];

        self::assertSame(
            'SELECT * FROM `PMA`',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = ['zoom_submit' => 'Go', 'table' => 'PMA', 'customWhereClause' => '`table` = \'WhereClause\''];

        self::assertSame(
            'SELECT * FROM `PMA` WHERE `table` = \'WhereClause\'',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = [
            'zoom_submit' => 'Go',
            'table' => 'PMA',
            'criteriaColumnNames' => ['rating'],
            'criteriaColumnOperators' => ['='],
            'criteriaValues' => ['PG-13'],
            'criteriaColumnTypes' => ['enum(\'G\', \'PG\', \'PG-13\', \'R\', \'NC-17\')'],
        ];

        self::assertSame(
            'SELECT * FROM `PMA` WHERE `rating` = \'PG-13\'',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );
    }

    public function testBuildSqlQueryWithWhereClauseUUID(): void
    {
        $search = new Search($this->createDatabaseInterface());
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/');
        $postParams = ['zoom_submit' => 'Go', 'table' => 'PMA'];

        self::assertSame(
            'SELECT * FROM `PMA`',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = ['zoom_submit' => 'Go', 'table' => 'PMA', 'customWhereClause' => ''];

        self::assertSame(
            'SELECT * FROM `PMA`',
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );

        $postParams = [
            'zoom_submit' => 'Go',
            'table' => 'PMA',
            'criteriaColumnNames' => ['id'],
            'criteriaColumnOperators' => ['='],
            'criteriaValues' => ['07ca1fdd-4805-11ed-a4dc-0242ac110002'],
            'criteriaColumnTypes' => ['uuid'],
        ];

        self::assertSame(
            "SELECT * FROM `PMA` WHERE `id` = '07ca1fdd-4805-11ed-a4dc-0242ac110002'",
            $search->buildSqlQuery($request->withParsedBody($postParams)),
        );
    }

    public function testBuildSqlQueryWithoutConditions(): void
    {
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/')->withParsedBody([
            'db' => 'opengis',
            'table' => 'world_cities',
            'geom_func' => [2 => ' '],
            'customWhereClause' => '',
            'session_max_rows' => '25',
            'orderByColumn' => '--nil--',
            'order' => 'ASC',
            'displayAllColumns' => 'true',
        ]);

        $search = new Search($this->createDatabaseInterface());
        self::assertSame('SELECT * FROM `world_cities`', $search->buildSqlQuery($request));
    }
}
