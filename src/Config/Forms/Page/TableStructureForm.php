<?php
/**
 * User preferences form
 */

declare(strict_types=1);

namespace PhpMyAdmin\Config\Forms\Page;

use PhpMyAdmin\Config\Forms\BaseForm;
use PhpMyAdmin\Config\Forms\User\MainForm;

class TableStructureForm extends BaseForm
{
    /** @return array<string, string[]> */
    public static function getForms(): array
    {
        return ['TableStructure' => MainForm::getForms()['TableStructure']];
    }

    public static function getName(): string
    {
        return '';
    }
}
