<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Controllers\Table\Structure;

use Fig\Http\Message\StatusCodeInterface;
use PhpMyAdmin\Config;
use PhpMyAdmin\Controllers\Table\Structure\ReservedWordCheckController;
use PhpMyAdmin\Http\Factory\ServerRequestFactory;
use PhpMyAdmin\Tests\AbstractTestCase;
use PhpMyAdmin\Tests\Stubs\ResponseRenderer;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ReservedWordCheckController::class)]
final class ReservedWordCheckControllerTest extends AbstractTestCase
{
    public function testWithoutFieldName(): void
    {
        $request = ServerRequestFactory::create()->createServerRequest('POST', 'https://example.com/');
        // phpcs:disable Generic.Files.LineLength.TooLong
        $expected = <<<'HTML'
<div class="alert alert-danger" role="alert">
  <img src="themes/dot.gif" title="" alt="" class="icon ic_s_error"> Missing parameter: field_name<a href="index.php?route=/url&url=https%3A%2F%2Fdocs.phpmyadmin.net%2Fen%2Flatest%2Ffaq.html%23faqmissingparameters" target="documentation"><img src="themes/dot.gif" title="Documentation" alt="Documentation" class="icon ic_b_help"></a><br>
</div>

HTML;
        // phpcs:enable

        $responseRenderer = new ResponseRenderer();
        $controller = new ReservedWordCheckController($responseRenderer, new Config());
        $response = $controller($request);

        self::assertFalse($responseRenderer->hasSuccessState());
        self::assertSame(StatusCodeInterface::STATUS_BAD_REQUEST, $response->getStatusCode());
        self::assertSame($expected, (string) $response->getBody());
    }
}
