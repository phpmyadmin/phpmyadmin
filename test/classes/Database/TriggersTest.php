<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Database;

use PhpMyAdmin\Database\Triggers;
use PhpMyAdmin\DatabaseInterface;
use PhpMyAdmin\ResponseRenderer;
use PhpMyAdmin\Template;
use PhpMyAdmin\Tests\AbstractTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Medium;

use function count;
use function implode;
use function preg_replace;

/**
 * @covers \PhpMyAdmin\Database\Triggers
 * @medium
 */
#[CoversClass(Triggers::class)]
#[Medium]
class TriggersTest extends AbstractTestCase
{
    /** @var Triggers */
    private $triggers;

    /** @var string[] */
    private $queries = [];

    /**
     * Set up
     */
    protected function setUp(): void
    {
        parent::setUp();
        parent::setGlobalConfig();
        parent::setLanguage();
        parent::setTheme();
        $GLOBALS['server'] = 0;
        $GLOBALS['cfg']['Server']['DisableIS'] = false;
        $GLOBALS['db'] = 'pma_test';
        $GLOBALS['table'] = 'table';
        $GLOBALS['PMA_PHP_SELF'] = 'index.php';

        $this->triggers = new Triggers(
            $GLOBALS['dbi'],
            new Template(),
            ResponseRenderer::getInstance()
        );
    }

    /**
     * Test for getDataFromRequest
     *
     * @param array $in  Input
     * @param array $out Expected output
     *
     * @dataProvider providerGetDataFromRequestEmpty
     */
    #[DataProvider('providerGetDataFromRequestEmpty')]
    public function testGetDataFromRequestEmpty(array $in, array $out): void
    {
        unset($_POST);
        foreach ($in as $key => $value) {
            if ($value === '') {
                continue;
            }

            $_POST[$key] = $value;
        }

        self::assertSame($out, $this->triggers->getDataFromRequest());
    }

    /**
     * Data provider for testGetDataFromRequestEmpty
     *
     * @return array
     */
    public static function providerGetDataFromRequestEmpty(): array
    {
        return [
            [
                [
                    'item_name' => '',
                    'item_table' => '',
                    'item_original_name' => '',
                    'item_action_timing' => '',
                    'item_event_manipulation' => '',
                    'item_definition' => '',
                    'item_definer' => '',
                ],
                [
                    'item_name' => '',
                    'item_table' => '',
                    'item_original_name' => '',
                    'item_action_timing' => '',
                    'item_event_manipulation' => '',
                    'item_definition' => '',
                    'item_definer' => '',
                ],
            ],
            [
                [
                    'item_name' => 'foo',
                    'item_table' => 'foo',
                    'item_original_name' => 'foo',
                    'item_action_timing' => 'foo',
                    'item_event_manipulation' => 'foo',
                    'item_definition' => 'foo',
                    'item_definer' => 'foo',
                ],
                [
                    'item_name' => 'foo',
                    'item_table' => 'foo',
                    'item_original_name' => 'foo',
                    'item_action_timing' => 'foo',
                    'item_event_manipulation' => 'foo',
                    'item_definition' => 'foo',
                    'item_definer' => 'foo',
                ],
            ],
        ];
    }

    /**
     * Test for getEditorForm
     *
     * @param array $data Data for trigger
     *
     * @dataProvider providerGetEditorFormAdd
     */
    #[DataProvider('providerGetEditorFormAdd')]
    public function testGetEditorFormAdd(array $data, string $matcher): void
    {
        $GLOBALS['server'] = 1;
        self::assertStringContainsString($matcher, $this->triggers->getEditorForm('pma_test', 'table', 'add', $data));
    }

    /**
     * Provider for testGetEditorFormAdd
     *
     * @return array
     */
    public static function providerGetEditorFormAdd(): array
    {
        $data = [
            'item_name' => '',
            'item_table' => 'table1',
            'item_original_name' => '',
            'item_action_timing' => '',
            'item_event_manipulation' => '',
            'item_definition' => '',
            'item_definer' => '',
        ];

        return [
            [$data, 'name="add_item"'],
            [$data, 'name="item_name"'],
            [$data, 'name="item_table"'],
            [$data, 'name="item_timing"'],
            [$data, 'name="item_event"'],
            [$data, 'name="item_definition"'],
            [$data, 'name="item_definer"'],
            [$data, 'name="editor_process_add"'],
        ];
    }

    /**
     * Test for getEditorForm
     *
     * @param array $data Data for trigger
     *
     * @dataProvider providerGetEditorFormEdit
     */
    #[DataProvider('providerGetEditorFormEdit')]
    public function testGetEditorFormEdit(array $data, string $matcher): void
    {
        $GLOBALS['server'] = 1;
        self::assertStringContainsString($matcher, $this->triggers->getEditorForm('pma_test', 'table', 'edit', $data));
    }

    /**
     * Provider for testGetEditorFormEdit
     *
     * @return array
     */
    public static function providerGetEditorFormEdit(): array
    {
        $data = [
            'item_name' => 'foo',
            'item_table' => 'table1',
            'item_original_name' => 'bar',
            'item_action_timing' => 'BEFORE',
            'item_event_manipulation' => 'INSERT',
            'item_definition' => 'SET @A=1;',
            'item_definer' => '',
        ];

        return [
            [$data, 'name="edit_item"'],
            [$data, 'name="item_name"'],
            [$data, 'name="item_table"'],
            [$data, 'name="item_timing"'],
            [$data, 'name="item_event"'],
            [$data, 'name="item_definition"'],
            [$data, 'name="item_definer"'],
            [$data, 'name="editor_process_edit"'],
        ];
    }

    /**
     * Test for getEditorForm
     *
     * @param array $data Data for trigger
     *
     * @dataProvider providerGetEditorFormAjax
     */
    #[DataProvider('providerGetEditorFormAjax')]
    public function testGetEditorFormAjax(array $data, string $matcher): void
    {
        $GLOBALS['server'] = 1;
        ResponseRenderer::getInstance()->setAjax(true);
        self::assertStringContainsString($matcher, $this->triggers->getEditorForm('pma_test', 'table', 'edit', $data));
        ResponseRenderer::getInstance()->setAjax(false);
    }

    /**
     * Provider for testGetEditorFormAjax
     *
     * @return array
     */
    public static function providerGetEditorFormAjax(): array
    {
        $data = [
            'item_name' => 'foo',
            'item_table' => 'table1',
            'item_original_name' => 'bar',
            'item_action_timing' => 'BEFORE',
            'item_event_manipulation' => 'INSERT',
            'item_definition' => 'SET @A=1;',
            'item_definer' => '',
        ];

        return [
            [$data, 'name="editor_process_edit"'],
            [$data, 'name="ajax_request"'],
        ];
    }

    /**
     * Test for getQueryFromRequest
     *
     * @param string $definer    Definer
     * @param string $name       Name
     * @param string $timing     Timing
     * @param string $event      Event
     * @param string $table      Table
     * @param string $definition Definition
     * @param string $query      Query
     * @param int    $num_err    Error number
     *
     * @dataProvider providerGetQueryFromRequest
     */
    #[DataProvider('providerGetQueryFromRequest')]
    public function testGetQueryFromRequest(
        string $definer,
        string $name,
        string $timing,
        string $event,
        string $table,
        string $definition,
        string $query,
        int $num_err
    ): void {
        global $errors;

        $errors = [];

        $_POST['item_definer'] = $definer;
        $_POST['item_name'] = $name;
        $_POST['item_timing'] = $timing;
        $_POST['item_event'] = $event;
        $_POST['item_table'] = $table;
        $_POST['item_definition'] = $definition;
        $GLOBALS['server'] = 1;

        self::assertSame($query, $this->triggers->getQueryFromRequest());
        self::assertCount($num_err, $errors);
    }

    /**
     * Data provider for testGetQueryFromRequest
     *
     * @return array
     */
    public static function providerGetQueryFromRequest(): array
    {
        return [
            [
                '',
                '',
                '',
                '',
                '',
                '',
                'CREATE TRIGGER ON  FOR EACH ROW ',
                5,
            ],
            [
                'root',
                'trigger',
                'BEFORE',
                'INSERT',
                'table`2',
                'SET @A=NULL',
                'CREATE TRIGGER `trigger` BEFORE INSERT ON  FOR EACH ROW SET @A=NULL',
                2,
            ],
            [
                'foo`s@host',
                'trigger`s test',
                'AFTER',
                'foo',
                'table3',
                'BEGIN SET @A=1; SET @B=2; END',
                'CREATE DEFINER=`foo``s`@`host` TRIGGER `trigger``s test`'
                    . ' AFTER ON  FOR EACH ROW BEGIN SET @A=1; SET @B=2; END',
                2,
            ],
            [
                'root@localhost',
                'trigger',
                'BEFORE',
                'INSERT',
                'table1',
                'SET @A=NULL',
                'CREATE DEFINER=`root`@`localhost` TRIGGER `trigger`'
                    . ' BEFORE INSERT ON `table1` FOR EACH ROW SET @A=NULL',
                0,
            ],
        ];
    }

    /**
     * @param int[]    $errorCodes
     * @param string[] $expectedQueries
     *
     * @dataProvider providerEditTrigger
     */
    #[DataProvider('providerEditTrigger')]
    public function testEditTrigger(string $newName, array $errorCodes, array $expectedQueries, string $error): void
    {
        $GLOBALS['errors'] = [];
        $_POST = $_REQUEST = [
            'editor_process_edit' => '1',
            'item_original_name' => 'old',
            'item_name' => $newName,
            'item_timing' => 'BEFORE',
            'item_event' => 'INSERT',
            'item_table' => 'table1',
            'item_definition' => 'SET @a=1',
        ];

        $triggers = new Triggers(
            $this->getDbiWithErrors($errorCodes),
            $this->createStub(Template::class),
            $this->createStub(ResponseRenderer::class)
        );
        $this->expectOutputRegex('/^/');
        $triggers->handleEditor();

        $queries = preg_replace('/pma_[0-9a-f]{16}/', 'pma_trial', $this->queries);
        self::assertSame($expectedQueries, $queries);
        self::assertStringContainsString($error, implode('', $GLOBALS['errors']));
        self::assertCount($error === '' ? 0 : 1, $GLOBALS['errors']);
    }

    public function testEditMissingTrigger(): void
    {
        $GLOBALS['errors'] = [];
        $_POST = $_REQUEST = [
            'editor_process_edit' => '1',
            'item_original_name' => 'missing',
            'item_name' => 'new',
            'item_timing' => 'BEFORE',
            'item_event' => 'INSERT',
            'item_table' => 'table1',
            'item_definition' => 'SET @a=1',
        ];

        $triggers = new Triggers(
            $this->getDbiWithErrors([]),
            $this->createStub(Template::class),
            $this->createStub(ResponseRenderer::class)
        );
        $this->expectOutputRegex('/^/');
        $triggers->handleEditor();

        self::assertSame([], $this->queries);
        self::assertStringContainsString(
            'No trigger with name `missing` found in database `pma_test`.',
            implode('', $GLOBALS['errors'])
        );
    }

    /** @return iterable<string, array{string, int[], string[], string}> */
    public static function providerEditTrigger(): iterable
    {
        $options = ' BEFORE INSERT ON `table1` FOR EACH ROW ';
        $trial = 'CREATE TRIGGER `pma_trial`' . $options . 'FOLLOWS `pma_trial` SET @a=1';
        $create = 'CREATE TRIGGER `old`' . $options . 'SET @a=1';
        $trialRename = 'CREATE TRIGGER `new`' . $options . 'FOLLOWS `new` SET @a=1';
        $rename = 'CREATE TRIGGER `new`' . $options . 'SET @a=1';
        $show = 'SHOW CREATE TRIGGER `new`;';
        $drop = 'DROP TRIGGER old;';

        yield 'accepted by MySQL' => ['old', [3011, 0, 0], [$trial, $drop, $create], ''];
        yield 'accepted by MariaDB' => ['old', [4031, 0, 0], [$trial, $drop, $create], ''];
        yield 'only the case changes' => [
            'OLD',
            [3011, 0, 0],
            [$trial, $drop, 'CREATE TRIGGER `OLD`' . $options . 'SET @a=1'],
            '',
        ];

        yield 'refused' => ['old', [1227], [$trial], '#1227'];
        yield 'accepted without FOLLOWS' => ['old', [1064, 1359, 0, 0], [$trial, $create, $drop, $create], ''];
        yield 'accepted by an old server' => ['old', [1064, 1235, 0, 0], [$trial, $create, $drop, $create], ''];
        yield 'syntax error' => ['old', [1064, 1064], [$trial, $create], '#1064'];
        yield 'renamed' => ['new', [3011, 1360, 0, 0], [$trialRename, $show, $drop, $rename], ''];
        yield 'new name is taken on MySQL' => ['new', [1359], [$trialRename], '#1359'];
        yield 'new name is taken on MariaDB' => ['new', [4031, 0, 1359], [$trialRename, $show, $rename], '#1359'];
        yield 'renamed without FOLLOWS' => [
            'new',
            [1064, 1359, 0, 0],
            [$trialRename, $create, $drop, $rename],
            '',
        ];

        yield 'drop fails' => ['old', [3011, 1142], [$trial, $drop], '#1142'];
        yield 'old version is restored' => [
            'old',
            [3011, 0, 1227, 0],
            [$trial, $drop, $create, 'CREATE TRIGGER backup'],
            '#1227',
        ];
    }

    /**
     * @param int[] $errorCodes Error code for each executed query, 0 if it succeeds
     */
    private function getDbiWithErrors(array $errorCodes): DatabaseInterface
    {
        $dbi = $this->createStub(DatabaseInterface::class);
        $dbi->method('escapeString')->willReturnArgument(0);
        $dbi->method('getTables')->willReturn(['table1']);
        $dbi->method('getTriggers')->willReturn([
            [
                'name' => 'old',
                'table' => 'table1',
                'action_timing' => 'BEFORE',
                'event_manipulation' => 'INSERT',
                'definition' => '',
                'definer' => '',
                'create' => 'CREATE TRIGGER backup',
                'drop' => 'DROP TRIGGER old',
            ],
        ]);
        $dbi->method('tryQuery')->willReturnCallback(
            function (string $query) use ($errorCodes): bool {
                $this->queries[] = $query;

                return $errorCodes[count($this->queries) - 1] === 0;
            }
        );
        $dbi->method('getError')->willReturnCallback(
            function () use ($errorCodes): string {
                $GLOBALS['errno'] = $errorCodes[count($this->queries) - 1];

                return '#' . $errorCodes[count($this->queries) - 1];
            }
        );

        return $dbi;
    }
}
