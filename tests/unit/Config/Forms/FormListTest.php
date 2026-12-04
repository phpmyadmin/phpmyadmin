<?php

declare(strict_types=1);

namespace PhpMyAdmin\Tests\Config\Forms;

use PhpMyAdmin\Config;
use PhpMyAdmin\Config\ConfigFile;
use PhpMyAdmin\Config\Forms\BaseForm;
use PhpMyAdmin\Config\Forms\BaseFormList;
use PhpMyAdmin\Config\Forms\Page\ExportForm as PageExportForm;
use PhpMyAdmin\Config\Forms\Page\PageFormList;
use PhpMyAdmin\Config\Forms\Setup\ExportForm as SetupExportForm;
use PhpMyAdmin\Config\Forms\Setup\SetupFormList;
use PhpMyAdmin\Config\Forms\User\ExportForm;
use PhpMyAdmin\Config\Forms\User\UserFormList;
use PhpMyAdmin\Tests\AbstractTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(BaseFormList::class)]
#[CoversClass(PageFormList::class)]
#[CoversClass(SetupFormList::class)]
#[CoversClass(UserFormList::class)]
class FormListTest extends AbstractTestCase
{
    /**
     * Tests for preferences forms.
     *
     * @param class-string<BaseFormList> $class     Class to test
     * @param class-string<BaseForm>     $formClass
     */
    #[DataProvider('formObjects')]
    public function testForms(string $class, string $formClass): void
    {
        $config = new Config();
        $cf = new ConfigFile($config->baseSettings);

        /* Static API */
        self::assertTrue($class::isValid('Export'));
        self::assertSame($formClass, $class::get('Export'));
        foreach ($class::getAllFormNames() as $form) {
            $formClass = $class::get($form);
            self::assertNotNull($formClass);
        }

        /* Instance handling */
        $forms = new $class($cf, $config);
        self::assertFalse($forms->hasErrors());
        self::assertSame('', $forms->displayErrors());

        self::assertFalse($forms->process());
        self::assertTrue($forms->hasErrors());
        self::assertStringContainsString('Missing data for', $forms->displayErrors());
    }

    /** @return array<array{class-string<BaseFormList>, class-string<BaseForm>}> */
    public static function formObjects(): array
    {
        return [
            [UserFormList::class, ExportForm::class],
            [PageFormList::class, PageExportForm::class],
            [SetupFormList::class, SetupExportForm::class],
        ];
    }

    public function testGetFields(): void
    {
        self::assertContains('Export/texytext_columns', UserFormList::getFields());
    }
}
