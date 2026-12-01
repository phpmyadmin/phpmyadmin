<?php

declare(strict_types=1);

namespace PhpMyAdmin\Config\Forms\User;

use PhpMyAdmin\Config\Forms\BaseForm;

use function is_int;

abstract class UserPreferencesForm extends BaseForm
{
    /** @return array<string, string[]> */
    abstract public static function getForms(): array;

    /** @return list<string> */
    public static function getFields(): array
    {
        $names = [];
        foreach (static::getForms() as $form) {
            foreach ($form as $k => $v) {
                $names[] = is_int($k) ? $v : $k;
            }
        }

        return $names;
    }
}
