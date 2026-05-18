<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests;

use PhpMyAdmin\Bookmark;
use PhpMyAdmin\ConfigStorage\Features\BookmarkFeature;
use PhpMyAdmin\ConfigStorage\RelationParameters;
use PhpMyAdmin\Dbal\DatabaseName;
use PhpMyAdmin\Dbal\TableName;
use PHPUnit\Framework\Attributes\CoversClass;

/**
 * @covers \PhpMyAdmin\Bookmark
 */
#[CoversClass(Bookmark::class)]
class BookmarkTest extends AbstractTestCase
{
    /**
     * Sets up the fixture, for example, opens a network connection.
     * This method is called before a test is executed.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['cfg']['Server']['user'] = 'root';
        $GLOBALS['cfg']['Server']['pmadb'] = 'phpmyadmin';
        $GLOBALS['cfg']['Server']['bookmarktable'] = 'pma_bookmark';
        $GLOBALS['cfg']['MaxCharactersInDisplayedSQL'] = 1000;
        $GLOBALS['cfg']['ServerDefault'] = 1;
        $GLOBALS['server'] = 1;
    }

    /**
     * Tests for Bookmark::getList()
     */
    public function testGetList(): void
    {
        $this->dummyDbi->addResult(
            'SELECT * FROM `phpmyadmin`.`pma_bookmark` WHERE ( `user` = \'\' OR `user` = \'root\' )'
                . ' AND ( dbase = \'\' OR dbase = \'sakila\' ) ORDER BY label ASC',
            [
                ['1', 'sakila', 'root', 'sakila-only', 'SELECT * FROM `actor` WHERE `actor_id` < 10;'],
                ['2', '', 'root', 'shared', 'SELECT 1;'],
            ],
            ['id', 'dbase', 'user', 'label', 'query']
        );
        $actual = Bookmark::getList(
            new BookmarkFeature(DatabaseName::fromValue('phpmyadmin'), TableName::fromValue('pma_bookmark')),
            $GLOBALS['dbi'],
            $GLOBALS['cfg']['Server']['user'],
            'sakila'
        );
        self::assertContainsOnlyInstancesOf(Bookmark::class, $actual);
        self::assertCount(2, $actual);
        $this->assertAllSelectsConsumed();
    }

    /**
     * Tests for Bookmark::get()
     */
    public function testGet(): void
    {
        $this->dummyDbi->addSelectDb('phpmyadmin');
        self::assertNull(Bookmark::get(
            $GLOBALS['dbi'],
            $GLOBALS['cfg']['Server']['user'],
            'phpmyadmin',
            '1'
        ));
        $this->assertAllSelectsConsumed();
    }

    public function testGetBlankDatabaseBookmarkById(): void
    {
        $_SESSION['relation'] = [
            $GLOBALS['server'] => RelationParameters::fromArray([
                'db' => 'phpmyadmin',
                'bookmarkwork' => true,
                'bookmark' => 'pma_bookmark',
            ])->toArray(),
        ];
        $this->dummyDbi->addResult(
            'SELECT * FROM `phpmyadmin`.`pma_bookmark` WHERE `id` = \'2\''
                . ' AND ( dbase = \'\' OR dbase = \'sakila\' ) AND (user = \'root\' OR user = \'\') LIMIT 1',
            [['2', '', 'root', 'shared', 'SELECT 1;']],
            ['id', 'dbase', 'user', 'label', 'query']
        );

        $bookmark = Bookmark::get($GLOBALS['dbi'], 'root', 'sakila', '2');
        self::assertNotNull($bookmark);
        self::assertSame('SELECT 1;', $bookmark->getQuery());
    }

    /**
     * Tests for Bookmark::save()
     */
    public function testSave(): void
    {
        $bookmarkData = [
            'bkm_database' => 'phpmyadmin',
            'bkm_user' => 'root',
            'bkm_sql_query' => 'SELECT "phpmyadmin"',
            'bkm_label' => 'bookmark1',
        ];

        $bookmark = Bookmark::createBookmark($GLOBALS['dbi'], $bookmarkData);
        self::assertNotFalse($bookmark);
        $this->dummyDbi->addSelectDb('phpmyadmin');
        self::assertFalse($bookmark->save());
        $this->assertAllSelectsConsumed();
    }
}
