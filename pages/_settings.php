<?php

/**
 * Maintenance page and announcement, shared by the frontend and backend settings.
 *
 * @var string $area
 */

use FriendsOfREDAXO\Maintenance\ConfigForm;
use FriendsOfREDAXO\Maintenance\Maintenance;

$addon = rex_addon::get('maintenance');

$preview = '<a class="btn btn-default" target="_blank" rel="noopener" href="' . rex_url::backendPage('maintenance/preview', ['type' => $area]) . '">'
    . $addon->i18n('maintenance_preview_open') . '</a>';

$form = ConfigForm::create($area, $preview);
$form->addFieldset($addon->i18n('maintenance_page_title_' . $area));

$form->addTextField('maintenance_' . $area . '_headline')->setLabel($addon->i18n('maintenance_headline_label'));
$form->addTextAreaField('maintenance_' . $area . '_text')->setLabel($addon->i18n('maintenance_text_label'));

$form->addRawField('<div class="maintenance-row">');

$field = $form->addTextField('redirect_' . $area . '_to_url');
$field->setLabel($addon->i18n('maintenance_redirect_label'));
$field->setNotice($addon->i18n('maintenance_redirect_notice'));
$field->setAttribute('type', 'url');
$field->getValidator()
    ->add('url', $addon->i18n('maintenance_redirect_invalid'))
    ->add('custom', $addon->i18n('maintenance_redirect_loop'), static function (string $url) use ($area): bool {
        // With YRewrite, the target can be a domain that is not locked
        return ('frontend' === $area && Maintenance::isYrewriteActive()) || !Maintenance::isRedirectLoop($url, $area);
    });

$field = $form->addInputField('number', 'maintenance_' . $area . '_update_interval');
$field->setLabel($addon->i18n('maintenance_update_interval_label'));
$field->setNotice($addon->i18n('maintenance_update_interval_notice'));
$field->setAttribute('class', 'form-control');
$field->setAttribute('min', '0');

$form->addRawField('</div>');

// The announcement is printed as raw HTML
if (rex::requireUser()->isAdmin()) {
    $key = 'backend' === $area ? 'backend_announcement' : 'announcement';
    $notice = $addon->i18n('maintenance_announcement_notice_' . $area);
    if ('frontend' === $area) {
        $notice .= '<br><code>' . rex_escape('<?= \FriendsOfREDAXO\Maintenance\Maintenance::getAnnouncement() ?>') . '</code>';
    }

    $form->addFieldset($addon->i18n('maintenance_announcement_title_' . $area));

    $field = $form->addTextAreaField($key);
    $field->setLabel($addon->i18n('maintenance_text_label'));
    $field->setNotice($notice);
    if ('' !== (string) $addon->getConfig('editor', '')) {
        $field->setAttribute('class', '###maintenance-settings-editor###');
    }

    $form->addRawField('<div class="maintenance-row maintenance-row-dates">');
    foreach (['start', 'end'] as $part) {
        $field = $form->addTextField($key . '_' . $part . '_date');
        $field->setLabel($addon->i18n('maintenance_announcement_' . $part));
        $field->setAttribute('type', 'datetime-local');
        $field->setAttribute('class', 'form-control maintenance-datetime');
    }
    $form->addRawField('</div>');
}

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('body', $form->get(), false);
echo $fragment->parse('core/page/section.php');
