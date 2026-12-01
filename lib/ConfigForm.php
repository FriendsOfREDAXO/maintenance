<?php

namespace FriendsOfREDAXO\Maintenance;

use Override;
use rex_config_form;
use rex_form_base;
use rex_form_raw_element;
use rex_i18n;

/**
 * Config form with labels on top, without legend for the initial fieldset
 * and with an optional button next to the save button.
 *
 * @internal
 */
final class ConfigForm extends rex_config_form
{
    private ?string $initialFieldset;

    private string $extraButton;

    protected function __construct(string $namespace, ?string $fieldset = null, bool $debug = false, string $extraButton = '')
    {
        $this->initialFieldset = $fieldset;
        $this->extraButton = $extraButton;

        parent::__construct($namespace, $fieldset, $debug);
    }

    public static function create(string $key, string $extraButton = ''): self
    {
        return new self('maintenance', $key, false, $extraButton);
    }

    /**
     * A fieldset named like the form has no legend.
     */
    #[Override]
    public function addFieldset($fieldset, array $attributes = [])
    {
        parent::addFieldset($fieldset === $this->initialFieldset ? $this->getName() : $fieldset, $attributes);
    }

    #[Override]
    public function addField($tag, $name, $value = null, array $attributes = [], $addElement = true)
    {
        $field = parent::addField($tag, $name, $value, $attributes, $addElement);
        $field->setLabelOnTop();

        return $field;
    }

    #[Override]
    protected function loadBackendConfig()
    {
        rex_form_base::loadBackendConfig();

        $extra = null;
        if ('' !== $this->extraButton) {
            $extra = new rex_form_raw_element($this->extraButton, $this);
            $extra->setAttribute('name', 'maintenance_extra');
        }

        $attributes = ['type' => 'submit', 'internal::useArraySyntax' => false, 'internal::fieldSeparateEnding' => true];
        $save = $this->addField('button', 'save', rex_i18n::msg('form_save'), $attributes, false);
        $this->addControlField(null, $save, null, null, $extra);
    }
}
