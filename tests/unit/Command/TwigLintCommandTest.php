<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Command;

use PhpMyAdmin\Command\TwigLintCommand;
use PhpMyAdmin\Config;
use PhpMyAdmin\Tests\AbstractTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use ReflectionMethod;
use Symfony\Component\Console\Command\Command;
use Twig\Error\SyntaxError;

use function array_multisort;
use function class_exists;
use function sort;

use const DIRECTORY_SEPARATOR;
use const SORT_REGULAR;

#[CoversClass(TwigLintCommand::class)]
class TwigLintCommandTest extends AbstractTestCase
{
    private TwigLintCommand $command;

    protected function setUp(): void
    {
        if (! class_exists(Command::class)) {
            self::markTestSkipped('The Symfony Console is missing');
        }

        parent::setUp();

        Config::getInstance()->set('environment', 'development');

        $this->command = new TwigLintCommand();
    }

    public function testGetFilesInfo(): void
    {
        $path = __DIR__ . '/../_data/file_listing';
        $filesInfos = $this->command->getFilesInfo($path);

        // Sort results to avoid file system test specific failures
        sort($filesInfos, SORT_REGULAR);

        self::assertSame([
            ['template' => '', 'file' => $path . DIRECTORY_SEPARATOR . 'one.txt'],
            ['template' => '', 'file' => $path . DIRECTORY_SEPARATOR . 'two.md'],
            [
                'template' => '0000' . "\n",
                'file' => $path . DIRECTORY_SEPARATOR . 'subfolder' . DIRECTORY_SEPARATOR . 'zero.txt',
            ],
            [
                'template' => 'key=value' . "\n",
                'file' => $path . DIRECTORY_SEPARATOR . 'subfolder' . DIRECTORY_SEPARATOR . 'one.ini',
            ],
        ], $filesInfos);
    }

    public function testGetFilesInfoInvalidFile(): void
    {
        $twigLintCommand = new TwigLintCommand();
        $path = __DIR__ . '/../_data/templates/lint_command';
        $filesFound = $twigLintCommand->getFilesInfo($path);

        self::assertCount(2, $filesFound);
        array_multisort($filesFound);
        self::assertSame('{{ file }}' . "\n", $filesFound[0]['template']);
        self::assertSame($path . DIRECTORY_SEPARATOR . 'foo-valid.twig', $filesFound[0]['file']);
        self::assertSame('{{ file }' . "\n", $filesFound[1]['template']);
        self::assertSame($path . DIRECTORY_SEPARATOR . 'foo-invalid.twig', $filesFound[1]['file']);
        self::assertArrayHasKey('exception', $filesFound[1]);
        $exception = $filesFound[1]['exception'];
        self::assertInstanceOf(SyntaxError::class, $exception);
        self::assertStringMatchesFormat(
            'Unexpected "}" in "%s%efoo-invalid.twig" at line %s.',
            $exception->getMessage(),
        );
    }

    public function testGetContext(): void
    {
        $context = (new ReflectionMethod(TwigLintCommand::class, 'getContext'))
            ->invokeArgs($this->command, ['{{ file }', 0]);

        self::assertSame([1 => '{{ file }'], $context);

        $context = (new ReflectionMethod(TwigLintCommand::class, 'getContext'))
            ->invokeArgs($this->command, ['{{ file }', 3]);

        self::assertSame([1 => '{{ file }'], $context);

        $context = (new ReflectionMethod(TwigLintCommand::class, 'getContext'))
            ->invokeArgs($this->command, ['{{ file }', 5]);

        self::assertSame([], $context);
    }
}
