<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Import;

use PhpMyAdmin\Config;
use PhpMyAdmin\Current;
use PhpMyAdmin\Import\AnalysedColumn;
use PhpMyAdmin\Import\ColumnType;
use PhpMyAdmin\Import\DecimalSize;
use PhpMyAdmin\Import\Import;
use PhpMyAdmin\Import\ImportSettings;
use PhpMyAdmin\Import\ImportTable;
use PhpMyAdmin\SqlParser\Lexer;
use PhpMyAdmin\SqlParser\Utils\BufferedQuery;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Tests\Stubs\ResponseRenderer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

use function array_map;
use function time;

use const PHP_INT_MAX;

#[CoversClass(Import::class)]
#[CoversClass(ImportTable::class)]
#[CoversClass(AnalysedColumn::class)]
final class ImportTest extends AbstractTestCase
{
    private Import $import;

    /**
     * Prepares environment for the test.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Current::$completeQuery = null;
        Current::$displayQuery = null;
        ImportSettings::$skipQueries = 0;
        ImportSettings::$maxSqlLength = 0;
        ImportSettings::$sqlQueryDisabled = false;
        ImportSettings::$executedQueries = 0;
        $this->import = new Import($this->createDatabaseInterface(), new ResponseRenderer(), new Config());
    }

    /**
     * Test for checkTimeout
     */
    public function testCheckTimeout(): void
    {
        //Reinit values.
        ImportSettings::$timestamp = time();
        ImportSettings::$maximumTime = 0;
        ImportSettings::$timeoutPassed = false;

        self::assertFalse($this->import->checkTimeout());

        //Reinit values.
        ImportSettings::$timestamp = time();
        ImportSettings::$maximumTime = 0;
        ImportSettings::$timeoutPassed = true;

        self::assertFalse($this->import->checkTimeout());

        //Reinit values.
        ImportSettings::$timestamp = time();
        ImportSettings::$maximumTime = 30;
        ImportSettings::$timeoutPassed = true;

        self::assertTrue($this->import->checkTimeout());

        //Reinit values.
        ImportSettings::$timestamp = time() - 15;
        ImportSettings::$maximumTime = 30;
        ImportSettings::$timeoutPassed = false;

        self::assertFalse($this->import->checkTimeout());

        //Reinit values.
        ImportSettings::$timestamp = time() - 60;
        ImportSettings::$maximumTime = 30;
        ImportSettings::$timeoutPassed = false;

        self::assertTrue($this->import->checkTimeout());
    }

    /**
     * Test for lookForUse
     */
    public function testLookForUse(): void
    {
        self::assertSame(
            '',
            $this->import->lookForUse('select 1 from myTable'),
        );

        self::assertSame(
            'anotherDb',
            $this->import->lookForUse('use anotherDb'),
        );

        self::assertSame(
            'anotherDb',
            $this->import->lookForUse('use `anotherDb`;'),
        );
    }

    /**
     * Test for getColumnAlphaName
     *
     * @param string $expected Expected result of the function
     * @param int    $num      The column number
     */
    #[DataProvider('provGetColumnAlphaName')]
    public function testGetColumnAlphaName(string $expected, int $num): void
    {
        self::assertSame($expected, $this->import->getColumnAlphaName($num));
    }

    /**
     * Data provider for testGetColumnAlphaName
     *
     * @return array<int, array{string, int}>
     */
    public static function provGetColumnAlphaName(): array
    {
        return [['A', 1], ['Z', 0], ['AA', 27], ['AZ', 52], ['BA', 53], ['BB', 54]];
    }

    /**
     * Test for getColumnNumberFromName
     *
     * @param int    $expected Expected result of the function
     * @param string $name     column name(i.e. "A", or "BC", etc.)
     */
    #[DataProvider('provGetColumnNumberFromName')]
    public function testGetColumnNumberFromName(int $expected, string $name): void
    {
        self::assertSame($expected, $this->import->getColumnNumberFromName($name));
    }

    /**
     * Data provider for testGetColumnNumberFromName
     *
     * @return array<int, array{int, string}>
     */
    public static function provGetColumnNumberFromName(): array
    {
        return [[1, 'A'], [26, 'Z'], [27, 'AA'], [52, 'AZ'], [53, 'BA'], [54, 'BB']];
    }

    /**
     * Test for getDecimalSize
     */
    #[DataProvider('provGetDecimalSize')]
    public function testGetDecimalSize(int $precision, int $scale, string $cell): void
    {
        $actual = DecimalSize::fromCell($cell);
        self::assertSame($precision, $actual->precision);
        self::assertSame($scale, $actual->scale);
    }

    /**
     * Data provider for testGetDecimalSize
     *
     * @return array{int, int, string}[]
     */
    public static function provGetDecimalSize(): array
    {
        return [[2, 1, '2.1'], [2, 1, '6.2'], [3, 1, '10.0'], [4, 2, '30.20']];
    }

    /**
     * Test for detectType
     *
     * @param ColumnType      $expected Expected result of the function
     * @param ColumnType|null $type     Last cumulative column type (VARCHAR or INT or
     *                           BIGINT or DECIMAL or NONE)
     * @param string          $cell     String representation of the cell for which a
     *                                       best-fit type is to be determined
     */
    #[DataProvider('provDetectType')]
    public function testDetectType(ColumnType $expected, ColumnType|null $type, string $cell): void
    {
        self::assertSame($expected, $this->import->detectType($type, $cell));
    }

    /**
     * Data provider for testDetectType
     *
     * @return array{ColumnType, ColumnType|null, string}[]
     */
    public static function provDetectType(): array
    {
        $data = [
            [ColumnType::None, null, 'NULL'],
            [ColumnType::None, ColumnType::None, 'NULL'],
            [ColumnType::Int, ColumnType::Int, 'NULL'],
            [ColumnType::Varchar, ColumnType::Varchar, 'NULL'],
            [ColumnType::Varchar, null, ''],
            [ColumnType::Varchar, ColumnType::Int, ''],
            [ColumnType::Int, ColumnType::Int, '10'],
            [ColumnType::Decimal, ColumnType::Decimal, '10.2'],
            [ColumnType::Decimal, ColumnType::Int, '10.2'],
            [ColumnType::Varchar, ColumnType::Varchar, 'test'],
            [ColumnType::Varchar, ColumnType::Int, 'test'],
        ];

        if (PHP_INT_MAX > 2147483647) {
            $data[] = [ColumnType::BigInt, ColumnType::BigInt, '2147483648'];
            $data[] = [ColumnType::BigInt, ColumnType::Int, '2147483648'];
        } else {
            // To be fixed ?
            // Can not detect a BIGINT since the value is over PHP_INT_MAX
            $data[] = [ColumnType::Varchar, ColumnType::BigInt, '2147483648'];
            $data[] = [ColumnType::Varchar, ColumnType::Int, '2147483648'];
        }

        return $data;
    }

    /**
     * Test for checkIfRollbackPossible
     *
     * @param string $sqlQuery SQL Query for which rollback is possible
     */
    #[DataProvider('provPMACheckIfRollbackPossiblePositive')]
    public function testCheckIfRollbackPossiblePositive(string $sqlQuery): void
    {
        Current::$database = 'PMA';

        self::assertTrue(
            $this->import->checkIfRollbackPossible($sqlQuery),
            'Test case for ' . $sqlQuery . ' is failed',
        );
    }

    /**
     * Data provider for testPMACheckIfRollbackPossiblePositive
     *
     * @return array<int, array<int, string>>
     */
    public static function provPMACheckIfRollbackPossiblePositive(): array
    {
        return [
            ['UPDATE `table_1` AS t1, `table_2` t2 SET `table_1`.`id` = `table_2`.`id` WHERE 1'],
            ['INSERT INTO `table_1` (id) VALUES (123)'],
            ['REPLACE INTO `table_1` (id) VALUES (123)'],
            ['DELETE FROM `table_1` WHERE TRUE'],
            ['SET @foo = 1'],
            ['SET @@max_connections = 1'],
            ['SET max_connections = 1'],
            ['SET @foo = 1, max_connections = 1'],
        ];
    }

    /**
     * Negative test for checkIfRollbackPossible
     *
     * @param string $sqlQuery SQL Query for which rollback is possible
     */
    #[DataProvider('provPMACheckIfRollbackPossibleNegative')]
    public function testCheckIfRollbackPossibleNegative(string $sqlQuery): void
    {
        Current::$database = 'PMA';

        self::assertFalse(
            $this->import->checkIfRollbackPossible($sqlQuery),
            'Test case for ' . $sqlQuery . ' is failed',
        );
    }

    /**
     * Data provider for testPMACheckIfRollbackPossibleNegative
     *
     * @return array<int, array<int, string>>
     */
    public static function provPMACheckIfRollbackPossibleNegative(): array
    {
        return [
            ['ALTER TABLE `table_1` DROP COLUMN id'],
            ['SELECT * FROM `test_db`.`test_table_complex`;'],
            ['SET GLOBAL max_connections = 1'],
            ['SET @@GLOBAL.max_connections = 1'],
            ['SET CHARACTER SET utf8mb4'],
            ['SET SESSION max_connections = 1'],
            ['SET @@SESSION.max_connections = 1'],
        ];
    }

    /**
     * Data provider for testSkipByteOrderMarksFromContents
     *
     * @return array<array{string, string}>
     */
    public static function providerContentWithByteOrderMarks(): array
    {
        return [
            ["\xEF\xBB\xBF blabla上海", ' blabla上海'],
            ["\xEF\xBB\xBF blabla", ' blabla'],
            ["\xEF\xBB\xBF blabla\xEF\xBB\xBF", " blabla\xEF\xBB\xBF"],
            ["\xFE\xFF blabla", ' blabla'],
            ["\xFE\xFF blabla\xFE\xFF", " blabla\xFE\xFF"],
            ["\xFF\xFE blabla", ' blabla'],
            ["\xFF\xFE blabla\xFF\xFE", " blabla\xFF\xFE"],
            [
                "\xEF\xBB\xBF\x44\x52\x4F\x50\x20\x54\x41\x42\x4C\x45\x20\x49\x46\x20\x45\x58\x49\x53\x54\x53",
                'DROP TABLE IF EXISTS',
            ],
        ];
    }

    /**
     * Test for skipByteOrderMarksFromContents
     *
     * @param string $input         The contents to strip BOM
     * @param string $cleanContents The contents cleaned
     */
    #[DataProvider('providerContentWithByteOrderMarks')]
    public function testSkipByteOrderMarksFromContents(string $input, string $cleanContents): void
    {
        self::assertSame($cleanContents, $this->import->skipByteOrderMarksFromContents($input));
    }

    /**
     * Test for runQuery
     */
    public function testRunQuery(): void
    {
        ImportSettings::$runQuery = true;
        $sqlData = [];

        $this->import->runQuery('SELECT 1', $sqlData);

        self::assertSame([], $sqlData);
        self::assertSame('', Current::$sqlQuery);
        self::assertNull(Current::$completeQuery);
        self::assertNull(Current::$displayQuery);

        $this->import->runQuery('SELECT 2', $sqlData);

        self::assertSame(['SELECT 1;'], $sqlData);
        self::assertSame('SELECT 1;', Current::$sqlQuery);
        self::assertSame('SELECT 1;', Current::$completeQuery);
        self::assertSame('SELECT 1;', Current::$displayQuery);

        $this->import->runQuery('', $sqlData);

        self::assertSame(['SELECT 1;', 'SELECT 2;'], $sqlData);

        self::assertSame('SELECT 2;', Current::$sqlQuery);
        self::assertSame('SELECT 1;SELECT 2;', Current::$completeQuery);
        self::assertSame('SELECT 1;SELECT 2;', Current::$displayQuery);
    }

    /**
     * Test for runQuery with SQL ending in a comment on repeated executions
     */
    public function testRunQueryEndingWithComment(): void
    {
        ImportSettings::$runQuery = true;
        $sqlData = [];

        // First execution of a query ending in a comment
        $this->import->runQuery('SELECT 1 -- foobar', $sqlData);
        $this->import->runQuery('', $sqlData);

        self::assertSame(["SELECT 1 -- foobar\n;"], $sqlData);
        self::assertSame("SELECT 1 -- foobar\n;", Current::$sqlQuery);

        // Repeated edit and execution of the query
        $this->import->runQuery(Current::$sqlQuery, $sqlData);
        $this->import->runQuery('', $sqlData);

        self::assertSame(["SELECT 1 -- foobar\n;", "SELECT 1 -- foobar\n;"], $sqlData);
        self::assertSame("SELECT 1 -- foobar\n;", Current::$sqlQuery);
    }

    /**
     * Test for runQuery with SQL ending in various comment types or delimiters
     */
    #[DataProvider('providerRunQueryEndingWithVariousComments')]
    public function testRunQueryEndingWithVariousComments(string $input, string $expected): void
    {
        ImportSettings::$runQuery = true;
        $sqlData = [];

        $this->import->runQuery($input, $sqlData);
        $this->import->runQuery('', $sqlData);

        self::assertSame([$expected], $sqlData);
        self::assertSame($expected, Current::$sqlQuery);

        // Re-running the buffered output must be idempotent
        $this->import->runQuery(Current::$sqlQuery, $sqlData);
        $this->import->runQuery('', $sqlData);

        self::assertSame([$expected, $expected], $sqlData);
        self::assertSame($expected, Current::$sqlQuery);
    }

    /** @return iterable<string, array{string, string}> */
    public static function providerRunQueryEndingWithVariousComments(): iterable
    {
        yield 'sql line comment' => ['SELECT 1 -- foobar', "SELECT 1 -- foobar\n;"];
        yield 'sql line comment with semicolon inside' => ['SELECT 1 -- foobar;', "SELECT 1 -- foobar;\n;"];
        yield 'sql line comment already ended by newline' => ["SELECT 1 -- foobar\n", "SELECT 1 -- foobar\n;"];
        yield 'sql line comment already ended by crlf' => ["SELECT 1 -- foobar\r\n", "SELECT 1 -- foobar\r\n;"];
        yield 'sql line comment ended by newline and spaces' => ["SELECT 1 -- foobar\n   ", "SELECT 1 -- foobar\n   ;"];
        yield 'bare sql line comment' => ['SELECT 1 --', "SELECT 1 --\n;"];
        yield 'hash comment' => ['SELECT 1 # hash comment', "SELECT 1 # hash comment\n;"];
        yield 'hash comment with semicolon inside' => ['SELECT 1 # hash;', "SELECT 1 # hash;\n;"];
        yield 'hash comment already ended by newline' => ["SELECT 1 # hash\n", "SELECT 1 # hash\n;"];
        yield 'closed block comment' => ['SELECT 1 /* block comment */', 'SELECT 1 /* block comment */;'];
        yield 'empty closed block comment' => ['SELECT 1 /**/', 'SELECT 1 /**/;'];
        yield 'unclosed block comment' => ['SELECT 1 /* unclosed', 'SELECT 1 /* unclosed'];
        yield 'malformed unclosed block comment' => ['SELECT 1 /*/', 'SELECT 1 /*/'];
        yield 'mysql executable comment' => ['SELECT /*!50000 1 */', 'SELECT /*!50000 1 */;'];
        yield 'mariadb executable comment' => ['SELECT /*M!100001 1 */', 'SELECT /*M!100001 1 */;'];
        yield 'already ending with semicolon' => ['SELECT 1;', 'SELECT 1;'];
        yield 'already ending with semicolon and spaces' => ['SELECT 1;   ', 'SELECT 1;   '];
        yield 'semicolon followed by line comment' => ['SELECT 1; -- trailing', "SELECT 1; -- trailing\n"];

        yield 'semicolon followed by line comment with newline' => [
            "SELECT 1; -- trailing\n",
            "SELECT 1; -- trailing\n",
        ];

        yield 'semicolon followed by block comment' => ['SELECT 1; /* trailing */', 'SELECT 1; /* trailing */'];
        yield 'comment only' => ['-- only a comment', '-- only a comment'];
        yield 'block comment only' => ['/* only a block comment */', '/* only a block comment */'];
        yield 'string containing line comment syntax' => ["SELECT '-- not a comment'", "SELECT '-- not a comment';"];
        yield 'string containing semicolon' => ["SELECT ';'", "SELECT ';';"];
        yield 'double minus arithmetic not comment' => ['SELECT 1 --1', 'SELECT 1 --1;'];
        yield 'block comment followed by line comment' => ['SELECT 1 /* c1 */ -- c2', "SELECT 1 /* c1 */ -- c2\n;"];
        yield 'line comment followed by block comment' => ["SELECT 1 -- c1\n/* c2 */", "SELECT 1 -- c1\n/* c2 */;"];
    }

    /**
     * Test that concatenating multiple queries preserves statement boundaries after comments
     *
     * @param list<string> $queries
     */
    #[DataProvider('providerRunQueryMultipleStatementsWithComments')]
    public function testRunQueryMultipleStatementsWithComments(array $queries, string $expectedComplete): void
    {
        ImportSettings::$runQuery = true;
        $sqlData = [];

        foreach ($queries as $query) {
            $this->import->runQuery($query, $sqlData);
        }

        $this->import->runQuery('', $sqlData);

        self::assertSame($expectedComplete, Current::$completeQuery);
        self::assertSame($expectedComplete, Current::$displayQuery);
    }

    /** @return iterable<string, array{list<string>, string}> */
    public static function providerRunQueryMultipleStatementsWithComments(): iterable
    {
        yield 'line comment before second query' => [
            ['SELECT 1 -- foobar', 'SELECT 2'],
            "SELECT 1 -- foobar\n;SELECT 2;",
        ];

        yield 'line comment containing semicolon before second query' => [
            ['SELECT 1 -- foobar;', 'SELECT 2'],
            "SELECT 1 -- foobar;\n;SELECT 2;",
        ];

        yield 'block comment before second query' => [
            ['SELECT 1 /* block */', 'SELECT 2'],
            'SELECT 1 /* block */;SELECT 2;',
        ];

        yield 'executable comment before second query' => [
            ['SELECT /*!50000 1 */', 'SELECT 2'],
            'SELECT /*!50000 1 */;SELECT 2;',
        ];

        yield 'semicolon and trailing line comment before second query' => [
            ['SELECT 1; -- trailing', 'SELECT 2'],
            "SELECT 1; -- trailing\nSELECT 2;",
        ];
    }

    /**
     * Test repeated BufferedQuery -> Import::runQuery round-trips simulating Edit & Go
     */
    #[DataProvider('providerRunQueryRoundTripWithBufferedQuery')]
    public function testRunQueryRoundTripWithBufferedQuery(string $initialSql, string $expectedDisplayedSql): void
    {
        $sql = $initialSql;

        for ($iteration = 0; $iteration < 3; $iteration++) {
            Current::$sqlQuery = '';
            Current::$completeQuery = '';
            Current::$displayQuery = '';
            ImportSettings::$executedQueries = 0;
            ImportSettings::$runQuery = true;

            $bq = new BufferedQuery($sql);
            $sqlData = [];

            while ($bq->query !== '') {
                $statement = $bq->extract(true);
                if ($statement === false || $statement === '') {
                    continue;
                }

                $this->import->runQuery($statement, $sqlData);
            }

            $this->import->runQuery('', $sqlData);

            self::assertSame($expectedDisplayedSql, Current::$displayQuery);
            $sql = Current::$displayQuery;
        }
    }

    /** @return iterable<string, array{string, string}> */
    public static function providerRunQueryRoundTripWithBufferedQuery(): iterable
    {
        yield 'single query ending in sql line comment' => ['SELECT 1 -- foobar', "SELECT 1 -- foobar\n;"];

        yield 'single query ending in line comment with semicolon' => [
            'SELECT 1 -- foobar;',
            "SELECT 1 -- foobar;\n;",
        ];

        yield 'single query ending in hash comment' => ['SELECT 1 # hash', "SELECT 1 # hash\n;"];
        yield 'single query ending in block comment' => ['SELECT 1 /* block */', 'SELECT 1 /* block */;'];
        yield 'single query ending in executable comment' => ['SELECT /*!50000 1 */', 'SELECT /*!50000 1 */;'];

        yield 'multi-statement with line comment' => [
            "SELECT 1 -- foobar\n; SELECT 2",
            "SELECT 1 -- foobar\n;SELECT 2;",
        ];
    }

    /**
     * Test that custom Lexer::$defaultDelimiter does not interfere with semicolon detection
     */
    public function testRunQueryIgnoresCustomDefaultDelimiter(): void
    {
        $previousDelimiter = Lexer::$defaultDelimiter;
        Lexer::$defaultDelimiter = '//';

        try {
            ImportSettings::$runQuery = true;
            $sqlData = [];

            $this->import->runQuery('SELECT 1;', $sqlData);
            $this->import->runQuery('', $sqlData);
            self::assertSame(['SELECT 1;'], $sqlData);

            $sqlData = [];
            $this->import->runQuery('SELECT 1 -- foobar', $sqlData);
            $this->import->runQuery('', $sqlData);
            self::assertSame(["SELECT 1 -- foobar\n;"], $sqlData);
        } finally {
            Lexer::$defaultDelimiter = $previousDelimiter;
        }
    }

    /**
     * @param list<string>                             $columns
     * @param list<list<mixed>>                        $rows
     * @param list<array{ColumnType, DecimalSize|int}> $expected
     */
    #[DataProvider('providerForTestAnalyzeTable')]
    public function testAnalyzeTable(array $columns, array $rows, array $expected): void
    {
        $import = new Import($this->createDatabaseInterface(), new ResponseRenderer(), new Config());
        self::assertEquals(
            array_map(static fn (array $column): AnalysedColumn => new AnalysedColumn(...$column), $expected),
            $import->analyzeTable(new ImportTable('test_table', $columns, $rows)),
        );
    }

    /** @return iterable<array-key, array{list<string>, list<list<mixed>>, list<array{ColumnType, DecimalSize|int}>}> */
    public static function providerForTestAnalyzeTable(): iterable
    {
        yield [
            ['empty', 'null', 'varchar', 'int', 'decimal', 'big decimal', 'emoji'],
            [['', 'NULL', 'varchar', '123', '123.123', '2147483647.2147483647', '⛵']],
            [
                [ColumnType::Varchar, 0],
                [ColumnType::Varchar, 10],
                [ColumnType::Varchar, 7],
                [ColumnType::Int, 3],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(6, 3)],
                [ColumnType::Varchar, 21],
                [ColumnType::Varchar, 1],
            ],
        ];

        if (PHP_INT_MAX > 2147483647) {
            yield [['bigint'], [['2222222222']], [[ColumnType::BigInt, 10]]];

            yield [
                ['col1', 'col2', 'col3', 'col4'],
                [['2147483646', '2147483647', '2147483648', '2147483649']],
                [[ColumnType::Int, 10], [ColumnType::Int, 10], [ColumnType::BigInt, 10], [ColumnType::BigInt, 10]],
            ];

            yield [
                ['less', 'equal', 'greater'],
                [['2147483648', '2147483648', '2147483648'], ['1.1', '214748364.1', '2147483648.1']],
                [
                    [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(10, 1)],
                    [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(10, 1)],
                    [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(11, 1)],
                ],
            ];

            yield [
                ['less', 'equal', 'greater'],
                [['21474836480.1', '21474836480.1', '21474836480.1'], ['2147483648', '21474836480', '214748364800']],
                [
                    [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(12, 1)],
                    [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(12, 1)],
                    [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(13, 1)],
                ],
            ];

            yield [
                ['less', 'equal', 'greater'],
                [['21474836480', '21474836480', '21474836480'], ['2147483648', '21474836480', '214748364800']],
                [[ColumnType::BigInt, 11], [ColumnType::BigInt, 11], [ColumnType::BigInt, 12]],
            ];

            yield [
                ['equal', 'greater'],
                [['2147483647', '2147483647'], ['2147483648', '21474836480']],
                [[ColumnType::BigInt, 10], [ColumnType::BigInt, 11]],
            ];

            yield [
                ['less', 'equal'],
                [['2147483648', '2147483648'], ['214748364', '2147483647']],
                [[ColumnType::BigInt, 10], [ColumnType::BigInt, 10]],
            ];
        } else {
            // Can not detect a BIGINT since the value is over PHP_INT_MAX
            yield [['bigint'], [['2222222222']], [[ColumnType::Varchar, 10]]];

            yield [
                ['col1', 'col2', 'col3', 'col4'],
                [['2147483646', '2147483647', '2147483648', '2147483649']],
                [[ColumnType::Int, 10], [ColumnType::Int, 10], [ColumnType::Varchar, 10], [ColumnType::Varchar, 10]],
            ];

            yield [
                ['less', 'equal', 'greater'],
                [['2147483648', '2147483648', '2147483648'], ['1.1', '214748364.1', '2147483648.1']],
                [[ColumnType::Varchar, 10], [ColumnType::Varchar, 10], [ColumnType::Varchar, 11]],
            ];

            yield [
                ['less', 'equal', 'greater'],
                [['21474836480.1', '21474836480.1', '21474836480.1'], ['2147483648', '21474836480', '214748364800']],
                [[ColumnType::Varchar, 12], [ColumnType::Varchar, 12], [ColumnType::Varchar, 12]],
            ];

            yield [
                ['less', 'equal', 'greater'],
                [['21474836480', '21474836480', '21474836480'], ['2147483648', '21474836480', '214748364800']],
                [[ColumnType::Varchar, 11], [ColumnType::Varchar, 11], [ColumnType::Varchar, 12]],
            ];

            yield [
                ['equal', 'greater'],
                [['2147483647', '2147483647'], ['2147483648', '21474836480']],
                [[ColumnType::Varchar, 10], [ColumnType::Varchar, 11]],
            ];

            yield [
                ['less', 'equal'],
                [['2147483648', '2147483648'], ['214748364', '2147483647']],
                [[ColumnType::Varchar, 10], [ColumnType::Varchar, 10]],
            ];
        }

        yield [
            ['col1', 'col2', 'col3', 'col4', 'col5'],
            [['1.1', '12.12', '123.123', '1.0', '1.2.3']],
            [
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(2, 1)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(4, 2)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(6, 3)],
                [ColumnType::Varchar, 3],
                [ColumnType::Varchar, 5],
            ],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['aa', 'aa', 'aa'], ['a', 'aa', 'aaa']],
            [[ColumnType::Varchar, 2], [ColumnType::Varchar, 2], [ColumnType::Varchar, 3]],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['1.1', '1.1', '1.1'], ['a', 'aa', 'aaa']],
            [[ColumnType::Varchar, 2], [ColumnType::Varchar, 2], [ColumnType::Varchar, 3]],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['11', '11', '11'], ['a', 'aa', 'aaa']],
            [[ColumnType::Varchar, 2], [ColumnType::Varchar, 2], [ColumnType::Varchar, 3]],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['2147483648', '2147483648', '2147483648'], ['aaaaaaaaa', 'aaaaaaaaaa', 'aaaaaaaaaaa']],
            [[ColumnType::Varchar, 10], [ColumnType::Varchar, 10], [ColumnType::Varchar, 11]],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['aaa', 'aaa', 'aaa'], ['1.1', '12.1', '123.1']],
            [[ColumnType::Varchar, 3], [ColumnType::Varchar, 3], [ColumnType::Varchar, 4]],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['12.1', '12.1', '12.1'], ['1.1', '12.1', '123.1']],
            [
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(3, 1)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(3, 1)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(4, 1)],
            ],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['1.12', '1.12', '12.12'], ['12.1', '1.12', '1.123']],
            [
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(3, 2)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(3, 2)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(4, 3)],
            ],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['123', '123', '123'], ['1.1', '12.1', '123.1']],
            [
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(3, 1)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(3, 1)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(4, 1)],
            ],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['aaaaaaaaaaa', 'aaaaaaaaaaa', 'aaaaaaaaaaa'], ['2147483648', '21474836480', '214748364800']],
            [[ColumnType::Varchar, 11], [ColumnType::Varchar, 11], [ColumnType::Varchar, 12]],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['aa', 'aa', 'aa'], ['1', '12', '123']],
            [[ColumnType::Varchar, 2], [ColumnType::Varchar, 2], [ColumnType::Varchar, 3]],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['12.1', '12.1', '12.1'], ['1', '12', '123']],
            [
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(3, 1)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(3, 1)],
                [ColumnType::Decimal, DecimalSize::fromPrecisionAndScale(4, 1)],
            ],
        ];

        yield [
            ['less', 'equal', 'greater'],
            [['12', '12', '12'], ['1', '12', '123']],
            [[ColumnType::Int, 2], [ColumnType::Int, 2], [ColumnType::Int, 3]],
        ];
    }
}
