<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Controllers\Table;

use PhpMyAdmin\ConfigStorage\Relation;
use PhpMyAdmin\Controllers\Table\ZoomSearchController;
use PhpMyAdmin\DatabaseInterface;
use PhpMyAdmin\Dbal\ResultInterface;
use PhpMyAdmin\ResponseRenderer;
use PhpMyAdmin\Table\Search;
use PhpMyAdmin\Template;
use PhpMyAdmin\Tests\AbstractTestCase;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @covers \PhpMyAdmin\Controllers\Table\ZoomSearchController
 */
#[CoversClass(ZoomSearchController::class)]
#[AllowMockObjectsWithoutExpectations]
class ZoomSearchControllerTest extends AbstractTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        parent::setGlobalConfig();

        $GLOBALS['db'] = 'db';
        $GLOBALS['table'] = 'table';

        $_POST = [
            'table' => 'table',
            'zoom_submit' => '1',
        ];
    }

    /**
     * @param string|array<int, string>|null $maxPlotLimit
     *
     * @dataProvider providerForTestZoomSubmitActionSanitizesMaxPlotLimit
     */
    #[DataProvider('providerForTestZoomSubmitActionSanitizesMaxPlotLimit')]
    public function testZoomSubmitActionSanitizesMaxPlotLimit($maxPlotLimit, int $expectedLimit): void
    {
        if ($maxPlotLimit !== null) {
            $_POST['maxPlotLimit'] = $maxPlotLimit;
        }

        $result = $this->createMock(ResultInterface::class);
        $result->method('fetchAssoc')->willReturn([]);

        $dbi = $this->createMock(DatabaseInterface::class);
        $dbi->method('getColumns')->willReturn([]);
        $dbi->method('getFieldsMeta')->willReturn([]);
        $dbi->expects(self::once())
            ->method('query')
            ->with('SELECT * FROM `table` LIMIT ' . $expectedLimit . ';')
            ->willReturn($result);

        $relation = $this->createMock(Relation::class);
        $relation->method('getForeigners')->willReturn([]);

        $template = $this->createMock(Template::class);
        $template->method('render')->willReturn('');

        $controller = new ZoomSearchController(
            $this->createMock(ResponseRenderer::class),
            $template,
            'db',
            'table',
            new Search($dbi),
            $relation,
            $dbi
        );

        $controller->zoomSubmitAction('', 'index.php');
    }

    /**
     * @return array<string, array{0: string|array<int, string>|null, 1: int}>
     */
    public static function providerForTestZoomSubmitActionSanitizesMaxPlotLimit(): array
    {
        return [
            'valid limit' => ['42', 42],
            'SQL injection payload' => ['1 PROCEDURE ANALYSE()', 1],
            'INTO OUTFILE payload' => ['1 INTO OUTFILE "/tmp/x"', 1],
            'zero' => ['0', 0],
            'negative' => ['-1', -1],
            'non-numeric' => ['abc', 0],
            'array' => [['1'], 1],
            'empty string' => ['', 500],
            'missing' => [null, 500],
        ];
    }
}
