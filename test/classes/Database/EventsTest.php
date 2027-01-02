<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Database;

use PhpMyAdmin\Database\Events;
use PhpMyAdmin\DatabaseInterface;
use PhpMyAdmin\ResponseRenderer;
use PhpMyAdmin\Template;
use PhpMyAdmin\Tests\AbstractTestCase;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

use function count;
use function implode;
use function preg_replace;

/**
 * @covers \PhpMyAdmin\Database\Events
 */
#[CoversClass(Events::class)]
#[AllowMockObjectsWithoutExpectations]
class EventsTest extends AbstractTestCase
{
    /** @var Events */
    private $events;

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
        $GLOBALS['text_dir'] = 'ltr';
        $GLOBALS['server'] = 0;
        $GLOBALS['db'] = 'db';
        $GLOBALS['table'] = 'table';
        $GLOBALS['PMA_PHP_SELF'] = 'index.php';
        $GLOBALS['cfg']['Server']['DisableIS'] = false;

        $this->events = new Events(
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
     * @dataProvider providerGetDataFromRequest
     */
    #[DataProvider('providerGetDataFromRequest')]
    public function testGetDataFromRequestEmpty(array $in, array $out): void
    {
        unset($_POST);
        foreach ($in as $key => $value) {
            if ($value === '') {
                continue;
            }

            $_POST[$key] = $value;
        }

        self::assertEquals($out, $this->events->getDataFromRequest());
    }

    /**
     * Data provider for testGetDataFromRequestEmpty
     *
     * @return array
     */
    public static function providerGetDataFromRequest(): array
    {
        return [
            [
                [
                    'item_name' => '',
                    'item_type' => '',
                    'item_original_name' => '',
                    'item_status' => '',
                    'item_execute_at' => '',
                    'item_interval_value' => '',
                    'item_interval_field' => '',
                    'item_starts' => '',
                    'item_ends' => '',
                    'item_definition' => '',
                    'item_preserve' => '',
                    'item_comment' => '',
                    'item_definer' => '',
                ],
                [
                    'item_name' => '',
                    'item_type' => 'ONE TIME',
                    'item_type_toggle' => 'RECURRING',
                    'item_original_name' => '',
                    'item_status' => '',
                    'item_execute_at' => '',
                    'item_interval_value' => '',
                    'item_interval_field' => '',
                    'item_starts' => '',
                    'item_ends' => '',
                    'item_definition' => '',
                    'item_preserve' => '',
                    'item_comment' => '',
                    'item_definer' => '',
                ],
            ],
            [
                [
                    'item_name' => 'foo',
                    'item_type' => 'RECURRING',
                    'item_original_name' => 'foo',
                    'item_status' => 'foo',
                    'item_execute_at' => 'foo',
                    'item_interval_value' => 'foo',
                    'item_interval_field' => 'foo',
                    'item_starts' => 'foo',
                    'item_ends' => 'foo',
                    'item_definition' => 'foo',
                    'item_preserve' => 'foo',
                    'item_comment' => 'foo',
                    'item_definer' => 'foo',
                ],
                [
                    'item_name' => 'foo',
                    'item_type' => 'RECURRING',
                    'item_type_toggle' => 'ONE TIME',
                    'item_original_name' => 'foo',
                    'item_status' => 'foo',
                    'item_execute_at' => 'foo',
                    'item_interval_value' => 'foo',
                    'item_interval_field' => 'foo',
                    'item_starts' => 'foo',
                    'item_ends' => 'foo',
                    'item_definition' => 'foo',
                    'item_preserve' => 'foo',
                    'item_comment' => 'foo',
                    'item_definer' => 'foo',
                ],
            ],
        ];
    }

    /**
     * Test for getEditorForm
     *
     * @param array  $data    Data for routine
     * @param string $matcher Matcher
     *
     * @dataProvider providerGetEditorFormAdd
     */
    #[DataProvider('providerGetEditorFormAdd')]
    public function testGetEditorFormAdd(array $data, string $matcher): void
    {
        ResponseRenderer::getInstance()->setAjax(false);
        self::assertStringContainsString($matcher, $this->events->getEditorForm('add', 'change', $data));
    }

    /**
     * Data provider for testGetEditorFormAdd
     *
     * @return array
     */
    public static function providerGetEditorFormAdd(): array
    {
        $data = [
            'item_name' => '',
            'item_type' => 'ONE TIME',
            'item_type_toggle' => 'RECURRING',
            'item_original_name' => '',
            'item_status' => '',
            'item_execute_at' => '',
            'item_interval_value' => '',
            'item_interval_field' => '',
            'item_starts' => '',
            'item_ends' => '',
            'item_definition' => '',
            'item_preserve' => '',
            'item_comment' => '',
            'item_definer' => '',
        ];

        return [
            [$data, '<input name="add_item"'],
            [$data, '<input type="text" name="item_name"'],
            [$data, '<select name="item_status"'],
            [$data, '<input name="item_type"'],
            [$data, '<input type="text" name="item_execute_at"'],
            [$data, '<input type="text" name="item_ends"'],
            [$data, '<textarea name="item_definition"'],
            [$data, '<input type="text" name="item_definer"'],
            [$data, '<input type="text" name="item_comment"'],
            [$data, '<input class="btn btn-primary" type="submit" name="editor_process_add"'],
        ];
    }

    /**
     * Test for getEditorForm
     *
     * @param array  $data    Data for routine
     * @param string $matcher Matcher
     *
     * @dataProvider providerGetEditorFormEdit
     */
    #[DataProvider('providerGetEditorFormEdit')]
    public function testGetEditorFormEdit(array $data, string $matcher): void
    {
        ResponseRenderer::getInstance()->setAjax(false);
        self::assertStringContainsString($matcher, $this->events->getEditorForm('edit', 'change', $data));
    }

    /**
     * Data provider for testGetEditorFormEdit
     *
     * @return array
     */
    public static function providerGetEditorFormEdit(): array
    {
        $data = [
            'item_name' => 'foo',
            'item_type' => 'RECURRING',
            'item_type_toggle' => 'ONE TIME',
            'item_original_name' => 'bar',
            'item_status' => 'ENABLED',
            'item_execute_at' => '',
            'item_interval_value' => '1',
            'item_interval_field' => 'DAY',
            'item_starts' => '',
            'item_ends' => '',
            'item_definition' => 'SET @A=1;',
            'item_preserve' => '',
            'item_comment' => '',
            'item_definer' => '',
        ];

        return [
            [$data, '<input name="edit_item"'],
            [$data, '<input type="text" name="item_name"'],
            [$data, '<select name="item_status"'],
            [$data, '<input name="item_type"'],
            [$data, '<input type="text" name="item_execute_at"'],
            [$data, '<input type="text" name="item_ends"'],
            [$data, '<textarea name="item_definition"'],
            [$data, '<input type="text" name="item_definer"'],
            [$data, '<input type="text" name="item_comment"'],
            [$data, '<input class="btn btn-primary" type="submit" name="editor_process_edit"'],
        ];
    }

    /**
     * Test for getEditorForm
     *
     * @param array  $data    Data for routine
     * @param string $matcher Matcher
     *
     * @dataProvider providerGetEditorFormAjax
     */
    #[DataProvider('providerGetEditorFormAjax')]
    public function testGetEditorFormAjax(array $data, string $matcher): void
    {
        ResponseRenderer::getInstance()->setAjax(true);
        self::assertStringContainsString($matcher, $this->events->getEditorForm('edit', 'change', $data));
        ResponseRenderer::getInstance()->setAjax(false);
    }

    /**
     * Data provider for testGetEditorFormAjax
     *
     * @return array
     */
    public static function providerGetEditorFormAjax(): array
    {
        $data = [
            'item_name' => '',
            'item_type' => 'RECURRING',
            'item_type_toggle' => 'ONE TIME',
            'item_original_name' => '',
            'item_status' => 'ENABLED',
            'item_execute_at' => '',
            'item_interval_value' => '',
            'item_interval_field' => 'DAY',
            'item_starts' => '',
            'item_ends' => '',
            'item_definition' => '',
            'item_preserve' => '',
            'item_comment' => '',
            'item_definer' => '',
        ];

        return [
            [$data, '<select name="item_type"'],
            [$data, '<input type="hidden" name="editor_process_edit"'],
            [$data, '<input type="hidden" name="ajax_request"'],
        ];
    }

    /**
     * Test for getQueryFromRequest
     *
     * @param array  $request Request
     * @param string $query   Query
     * @param int    $num_err Error number
     *
     * @dataProvider providerGetQueryFromRequest
     */
    #[DataProvider('providerGetQueryFromRequest')]
    public function testGetQueryFromRequest(array $request, string $query, int $num_err): void
    {
        global $errors;

        $errors = [];

        unset($_POST);
        $_POST = $request;

        $dbi = $this->createMock(DatabaseInterface::class);
        $dbi->method('escapeString')->willReturnArgument(0);
        $GLOBALS['dbi'] = $dbi;

        self::assertSame($query, $this->events->getQueryFromRequest());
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
            // Testing success
            [
                [ // simple once-off event
                    'item_name' => 's o m e e v e n t\\',
                    'item_type' => 'ONE TIME',
                    'item_execute_at' => '2050-01-01 00:00:00',
                    'item_definition' => 'SET @A=0;',
                ],
                'CREATE EVENT `s o m e e v e n t\` ON SCHEDULE AT \'2050-01-01 ' .
                '00:00:00\' ON COMPLETION NOT PRESERVE DO SET @A=0;',
                0,
            ],
            [
                [ // full once-off event
                    'item_name' => 'evn',
                    'item_definer' => 'me@home',
                    'item_type' => 'ONE TIME',
                    'item_execute_at' => '2050-01-01 00:00:00',
                    'item_preserve' => 'ON',
                    'item_status' => 'ENABLED',
                    'item_definition' => 'SET @A=0;',
                ],
                'CREATE DEFINER=`me`@`home` EVENT `evn` ON SCHEDULE AT ' .
                '\'2050-01-01 00:00:00\' ON COMPLETION PRESERVE ENABLE DO SET @A=0;',
                0,
            ],
            [
                [ // simple recurring event
                    'item_name' => 'rec_``evn',
                    'item_type' => 'RECURRING',
                    'item_interval_value' => '365',
                    'item_interval_field' => 'DAY',
                    'item_status' => 'DISABLED',
                    'item_definition' => 'SET @A=0;',
                ],
                'CREATE EVENT `rec_````evn` ON SCHEDULE EVERY 365 DAY ON ' .
                'COMPLETION NOT PRESERVE DISABLE DO SET @A=0;',
                0,
            ],
            [
                [ // full recurring event
                    'item_name' => 'rec_evn2',
                    'item_definer' => 'evil``user><\\@work\\',
                    'item_type' => 'RECURRING',
                    'item_interval_value' => '365',
                    'item_interval_field' => 'DAY',
                    'item_starts' => '1900-01-01',
                    'item_ends' => '2050-01-01',
                    'item_preserve' => 'ON',
                    'item_status' => 'SLAVESIDE_DISABLED',
                    'item_definition' => 'SET @A=0;',
                ],
                'CREATE DEFINER=`evil````user><\`@`work\` EVENT `rec_evn2` ON ' .
                'SCHEDULE EVERY 365 DAY STARTS \'1900-01-01\' ENDS \'2050-01-01\' ' .
                'ON COMPLETION PRESERVE DISABLE ON SLAVE DO SET @A=0;',
                0,
            ],
            // Testing failures
            [
                [], // empty request
                'CREATE EVENT ON SCHEDULE ON COMPLETION NOT PRESERVE DO ',
                3,
            ],
            [
                [
                    'item_name' => 's o m e e v e n t\\',
                    'item_definer' => 'someuser', // invalid definer format
                    'item_type' => 'ONE TIME',
                    'item_execute_at' => '', // no execution time
                    'item_definition' => 'SET @A=0;',
                ],
                'CREATE EVENT `s o m e e v e n t\` ON SCHEDULE ON COMPLETION NOT PRESERVE DO SET @A=0;',
                2,
            ],
            [
                [
                    'item_name' => 'rec_``evn',
                    'item_type' => 'RECURRING',
                    'item_interval_value' => '', // no interval value
                    'item_interval_field' => 'DAY',
                    'item_status' => 'DISABLED',
                    'item_definition' => 'SET @A=0;',
                ],
                'CREATE EVENT `rec_````evn` ON SCHEDULE ON COMPLETION NOT PRESERVE DISABLE DO SET @A=0;',
                1,
            ],
            [
                [ // simple recurring event
                    'item_name' => 'rec_``evn',
                    'item_type' => 'RECURRING',
                    'item_interval_value' => '365',
                    'item_interval_field' => 'CENTURIES', // invalid interval field
                    'item_status' => 'DISABLED',
                    'item_definition' => 'SET @A=0;',
                ],
                'CREATE EVENT `rec_````evn` ON SCHEDULE ON COMPLETION NOT PRESERVE DISABLE DO SET @A=0;',
                1,
            ],
        ];
    }

    /** @dataProvider eventSchedulerStatusProvider */
    #[DataProvider('eventSchedulerStatusProvider')]
    public function testGetEventSchedulerStatus(string $expected, string $variableValue): void
    {
        $dbiDummy = $this->createDbiDummy();
        $dbiDummy->removeDefaultResults();
        $dbiDummy->addResult(
            "SHOW GLOBAL VARIABLES LIKE 'event_scheduler'",
            [['event_scheduler', $variableValue]],
            ['Variable_name', 'Value']
        );

        $dbi = $this->createDatabaseInterface($dbiDummy);
        $events = new Events($dbi, $this->createStub(Template::class), $this->createStub(ResponseRenderer::class));

        self::assertSame($expected, $events->getEventSchedulerStatus());
        $dbiDummy->assertAllQueriesConsumed();
    }

    /** @return iterable<int, array{string, string}> */
    public static function eventSchedulerStatusProvider(): iterable
    {
        yield ['ON', 'ON'];
        yield ['OFF', 'OFF'];
        yield ['DISABLED', 'DISABLED'];
        yield ['ON', 'On'];
        yield ['OFF', 'Off'];
        yield ['DISABLED', 'Disabled'];
        yield ['ON', '1'];
        yield ['OFF', '0'];
        yield ['OFF', 'Unknown'];
    }

    /**
     * @param int[]    $errorCodes
     * @param string[] $expectedQueries
     *
     * @dataProvider providerEditEvent
     */
    #[DataProvider('providerEditEvent')]
    public function testEditEvent(string $newName, array $errorCodes, array $expectedQueries, string $error): void
    {
        $GLOBALS['errors'] = [];
        $_POST = $_REQUEST = [
            'editor_process_edit' => '1',
            'item_original_name' => 'old',
            'item_name' => $newName,
            'item_type' => 'RECURRING',
            'item_interval_value' => '1',
            'item_interval_field' => 'DAY',
            'item_status' => 'ENABLED',
            'item_definition' => 'SELECT 1',
        ];

        $events = new Events(
            $this->getDbiWithErrors($errorCodes),
            $this->createStub(Template::class),
            $this->createStub(ResponseRenderer::class)
        );
        $this->expectOutputRegex('/^/');
        $events->handleEditor();

        $queries = preg_replace('/pma_[0-9a-f]{16}/', 'pma_trial', $this->queries);
        self::assertSame($expectedQueries, $queries);
        self::assertStringContainsString($error, implode('', $GLOBALS['errors']));
        self::assertCount($error === '' ? 0 : 1, $GLOBALS['errors']);
    }

    /** @return iterable<string, array{string, int[], string[], string}> */
    public static function providerEditEvent(): iterable
    {
        $schedule = ' ON SCHEDULE EVERY 1 DAY ON COMPLETION ';
        $trial = 'CREATE EVENT `pma_trial`' . $schedule . 'PRESERVE DISABLE DO SELECT 1';
        $dropTrial = 'DROP EVENT IF EXISTS `pma_trial`;';
        $drop = "DROP EVENT IF EXISTS `old`;\n";
        $create = 'CREATE EVENT `old`' . $schedule . 'NOT PRESERVE ENABLE DO SELECT 1';
        $trialRename = 'CREATE EVENT `new`' . $schedule . 'PRESERVE DISABLE DO SELECT 1';
        $rename = 'CREATE EVENT `new`' . $schedule . 'NOT PRESERVE ENABLE DO SELECT 1';
        $changeCase = 'CREATE EVENT `OLD`' . $schedule . 'NOT PRESERVE ENABLE DO SELECT 1';

        yield 'accepted' => ['old', [0, 0, 0, 0], [$trial, $dropTrial, $drop, $create], ''];
        yield 'refused' => ['old', [1227], [$trial], 'failed: "CREATE EVENT `old`'];
        yield 'trial can not be removed' => ['old', [0, 1227], [$trial, $dropTrial], '#1227'];
        yield 'only the case changes' => ['OLD', [0, 0, 0, 0], [$trial, $dropTrial, $drop, $changeCase], ''];
        yield 'renamed' => [
            'new',
            [0, 0, 0, 0],
            [$trialRename, 'DROP EVENT IF EXISTS `new`;', $drop, $rename],
            '',
        ];

        yield 'new name is taken' => ['new', [1537], [$trialRename], '#1537'];
        yield 'drop fails' => ['old', [0, 0, 1227], [$trial, $dropTrial, $drop], '#1227'];
        yield 'old version is restored' => [
            'old',
            [0, 0, 0, 1227, 0],
            [$trial, $dropTrial, $drop, $create, 'CREATE EVENT backup'],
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
        $dbi->method('getDefinition')->willReturn('CREATE EVENT backup');
        $dbi->method('tryQuery')->willReturnCallback(
            function (string $query) use ($errorCodes): bool {
                $this->queries[] = $query;

                return $errorCodes[count($this->queries) - 1] === 0;
            }
        );
        $dbi->method('getError')->willReturnCallback(
            function () use ($errorCodes): string {
                $last = count($this->queries) - 1;

                return '#' . $errorCodes[$last] . ' - ' . $this->queries[$last];
            }
        );

        return $dbi;
    }
}
