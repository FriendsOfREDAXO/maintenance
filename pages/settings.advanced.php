<?php

use FriendsOfREDAXO\Maintenance\ConfigForm;

$addon = rex_addon::get('maintenance');

$form = ConfigForm::create('advanced');
$form->addFieldset($addon->i18n('maintenance_advanced_title'));

$field = $form->addSelectField('http_response_code');
$field->setLabel($addon->i18n('maintenance_http_response_code_label'));
$select = $field->getSelect();
$select->addOption('503 Service Unavailable', '503');
$select->addOption('403 Forbidden', '403');

$field = $form->addCheckboxField('silent_mode');
$field->setLabel($addon->i18n('maintenance_silent_mode_label'));
$field->addOption($addon->i18n('maintenance_silent_mode_enable'), 1);

$field = $form->addInputField('number', 'retry_after');
$field->setLabel($addon->i18n('maintenance_retry_after_label'));
$field->setNotice($addon->i18n('maintenance_retry_after_notice'));
$field->setAttribute('class', 'form-control');
$field->setAttribute('min', '0');

$field = $form->addTextField('editor');
$field->setLabel($addon->i18n('maintenance_editor_label'));
$field->setNotice($addon->i18n('maintenance_editor_notice'));

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('body', $form->get(), false);
echo $fragment->parse('core/page/section.php');
