<?php

use FriendsOfREDAXO\Maintenance\ConfigForm;
use FriendsOfREDAXO\Maintenance\Maintenance;

$addon = rex_addon::get('maintenance');
$isAdmin = rex::requireUser()->isAdmin();

$form = ConfigForm::create('exceptions');
$form->addFieldset($addon->i18n('maintenance_exceptions_title'));

$field = $form->addSelectField('block_frontend_rex_user');
$field->setLabel($addon->i18n('maintenance_rex_user_label'));
$field->setNotice($addon->i18n('maintenance_rex_user_notice'));
$select = $field->getSelect();
$select->addOption($addon->i18n('maintenance_rex_user_allowed'), 0);
$select->addOption($addon->i18n('maintenance_rex_user_blocked'), 1);

if ($isAdmin) {
    $ipButtons = '';
    $ips = array_unique(array_filter([
        $addon->i18n('maintenance_add_ip') => rex_server('REMOTE_ADDR', 'string', ''),
        $addon->i18n('maintenance_add_server_ip') => rex_server('SERVER_ADDR', 'string', ''),
    ]));
    foreach ($ips as $label => $ip) {
        $ipButtons .= ' <button class="btn btn-default btn-xs" type="button" data-maintenance-ip="' . rex_escape($ip) . '">' . $label . ' (' . rex_escape($ip) . ')</button>';
    }

    $field = $form->addTextField('allowed_ips');
    $field->setLabel($addon->i18n('maintenance_allowed_ips_label'));
    $field->setNotice($addon->i18n('maintenance_allowed_ips_notice') . $ipButtons);
    $field->setAttribute('data-maintenance-ips', '');
    $field->getValidator()->add('custom', $addon->i18n('maintenance_allowed_ips_invalid'), static function (string $value): bool {
        foreach (array_filter(array_map(trim(...), explode(',', $value))) as $ip) {
            if (true !== (new Maintenance())->checkIp($ip)) {
                return false;
            }
        }
        return true;
    });
}

$field = $form->addSelectField('authentication_mode');
$field->setLabel($addon->i18n('maintenance_authentication_mode_label'));
$field->setNotice($addon->i18n('maintenance_authentication_mode_notice')
    . '<span data-maintenance-renew hidden><br><label><input type="checkbox" checked> ' . $addon->i18n('maintenance_secret_renew') . '</label></span>');
$field->setAttribute('data-maintenance-mode', '');
$select = $field->getSelect();
$select->addOption($addon->i18n('maintenance_authentication_mode_url'), 'URL');
$select->addOption($addon->i18n('maintenance_authentication_mode_password'), 'password');

$field = $form->addTextField('maintenance_secret');
$field->setLabel($addon->i18n('maintenance_secret_label'));
$field->setNotice('<button class="btn btn-default btn-xs" type="button" data-maintenance-generate>' . $addon->i18n('maintenance_secret_generate') . '</button>');
$field->setAttribute('type', 'password');
$field->setAttribute('autocomplete', 'new-password');
$field->setAttribute('data-maintenance-secret', '');

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('body', $form->get(), false);
echo $fragment->parse('core/page/section.php');
