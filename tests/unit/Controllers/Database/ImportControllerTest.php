<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Controllers\Database;

use Fig\Http\Message\StatusCodeInterface;
use PhpMyAdmin\Clock\Clock;
use PhpMyAdmin\Config;
use PhpMyAdmin\Config\PageSettings;
use PhpMyAdmin\Config\UserPreferences;
use PhpMyAdmin\ConfigStorage\Relation;
use PhpMyAdmin\Controllers\Database\ImportController;
use PhpMyAdmin\Current;
use PhpMyAdmin\DbTableExists;
use PhpMyAdmin\Encoding;
use PhpMyAdmin\Http\Factory\ServerRequestFactory;
use PhpMyAdmin\Import\Ajax;
use PhpMyAdmin\Import\ImportForm;
use PhpMyAdmin\Template;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Tests\Stubs\DbiDummy;
use PhpMyAdmin\Tests\Stubs\IniReaderStub;
use PhpMyAdmin\Tests\Stubs\ResponseRenderer;
use PHPUnit\Framework\Attributes\CoversClass;
use Random\Engine\Mt19937;
use Random\Randomizer;

#[CoversClass(ImportController::class)]
final class ImportControllerTest extends AbstractTestCase
{
    public function testController(): void
    {
        Current::$server = 1;
        $_SERVER['SCRIPT_NAME'] = 'index.php';
        Current::$database = 'test_db';

        // Charsets known to every iconv implementation, so the rendered list doesn't depend on the host
        Encoding::setEngine(Encoding::ENGINE_ICONV);
        $config = Config::$instance = new Config();
        $config->set('AvailableCharsets', ['iso-8859-1', 'windows-1252', 'utf-8']);
        $config->set('GZipDump', false);
        $config->set('BZipDump', false);
        $config->set('ZipDump', false);

        $dbiDummy = $this->createDbiDummy();
        $dbiDummy->addSelectDb('test_db');

        $request = ServerRequestFactory::create()->createServerRequest('GET', 'https://example.com/')
            ->withQueryParams(['route' => '/database/import', 'db' => 'test_db']);

        $response = ($this->getImportController($dbiDummy, $config))($request);

        $dbiDummy->assertAllSelectsConsumed();
        self::assertSame(StatusCodeInterface::STATUS_OK, $response->getStatusCode());
        self::assertStringEqualsFile(
            __DIR__ . '/Fixtures/Import-testController.html',
            (string) $response->getBody(),
        );
    }

    private function getImportController(DbiDummy $dbiDummy, Config $config): ImportController
    {
        $dbi = $this->createDatabaseInterface($dbiDummy, $config);
        $relation = new Relation($dbi, $config);
        $userPreferences = new UserPreferences($dbi, $relation, new Template($config), $config, new Clock());
        $responseRenderer = new ResponseRenderer();

        return new ImportController(
            $responseRenderer,
            new PageSettings($userPreferences, $responseRenderer, $config),
            new DbTableExists($dbi),
            new ImportForm(
                $dbi,
                $config,
                new Ajax(new Randomizer(new Mt19937(42))),
                $this->createPluginFactory($dbi, $config),
                new IniReaderStub(['upload_max_filesize' => '2M', 'post_max_size' => '8M']),
            ),
        );
    }
}
