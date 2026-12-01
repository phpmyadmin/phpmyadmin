<?php
/**
 * Base class for preferences.
 */

declare(strict_types=1);

namespace PhpMyAdmin\Config\Forms;

use PhpMyAdmin\Config;
use PhpMyAdmin\Config\ConfigFile;
use PhpMyAdmin\Config\FormDisplay;

/**
 * Base form for user preferences
 */
abstract class BaseForm extends FormDisplay
{
    /**
     * @param ConfigFile $configFile Config file instance
     * @param int|null   $serverId   0 if new server, validation; >= 1 if editing a server
     */
    final public function __construct(ConfigFile $configFile, Config $config, int|null $serverId = null)
    {
        parent::__construct($configFile, $config);

        foreach (static::getForms() as $formName => $form) {
            $this->registerForm($formName, $form, $serverId);
        }
    }

    /**
     * List of available forms, each form is described as an array of fields to display.
     * Fields MUST have their counterparts in the $cfg array.
     *
     * To define form field, use the notation below:
     * $forms['Form group']['Form name'] = array('Option/path');
     *
     * You can assign default values set by special button ("set value: ..."), eg.:
     * 'Servers/1/pmadb' => 'phpmyadmin'
     *
     * To group options, use:
     * ':group:' . __('group name') // just define a group
     * or
     * 'option' => ':group' // group starting from this option
     * End group blocks with:
     * ':group:end'
     *
     * @return array<string, string[]|array{Servers: array<int, array<int|string, string|int>>}>
     */
    abstract public static function getForms(): array;

    abstract public static function getName(): string;
}
