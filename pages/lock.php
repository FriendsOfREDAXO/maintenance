<?php

use FriendsOfREDAXO\Maintenance\Maintenance;
use FriendsOfREDAXO\Maintenance\Schedule;

$addon = rex_addon::get('maintenance');
$isAdmin = rex::requireUser()->isAdmin();
$yrewrite = Maintenance::isYrewriteActive();
$csrfToken = rex_csrf_token::factory('maintenance_lock');

$schedules = (array) $addon->getConfig('schedules', []);
$domainStatus = (array) $addon->getConfig('domain_status', []);

// Rows: field name => area data
$rows = [];
if ($isAdmin) {
    $rows['backend'] = [
        'label' => rex_i18n::rawMsg('maintenance_lock_backend_label'),
        'notice' => $addon->i18n('maintenance_lock_backend_notice'),
        'locked' => (bool) $addon->getConfig('block_backend', false),
        'schedule' => Schedule::normalize($schedules['backend'] ?? null),
        'url' => null,
    ];
}
$rows['frontend'] = [
    'label' => rex_i18n::rawMsg($yrewrite ? 'maintenance_lock_all_domains' : 'maintenance_lock_frontend'),
    'notice' => $yrewrite ? $addon->i18n('maintenance_lock_all_domains_notice') : '',
    'locked' => (bool) $addon->getConfig('block_frontend', false),
    'schedule' => Schedule::normalize($schedules['frontend'] ?? null),
    'url' => $yrewrite ? null : rex::getServer(),
];
$domains = [];
if ($yrewrite) {
    foreach (rex_yrewrite::getDomains() as $domain) {
        $name = $domain->getName();
        if ('default' === $name) {
            continue;
        }
        $key = 'domain_' . md5($name);
        $domains[$key] = $name;
        $rows[$key] = [
            'label' => $name,
            'notice' => '',
            'locked' => (bool) ($domainStatus[$name] ?? false),
            'schedule' => Schedule::normalize($schedules['domains'][$name] ?? null),
            'url' => $domain->getUrl(),
        ];
    }
}

if (rex_post('save', 'bool')) {
    $errors = [];
    $now = time();

    foreach ($rows as $key => &$row) {
        $posted = array_filter(rex_post($key, 'array', []), is_string(...));
        $old = $row['schedule'];
        // The state may have changed since the form was opened, so only apply what the user has changed
        $was = ['locked' => $posted['was_locked'] ?? '0', 'start' => $posted['was_start'] ?? '', 'end' => $posted['was_end'] ?? ''];
        // After an error, the next submit is compared with the currently stored state
        $row['was'] = ['locked' => $row['locked'] ? '1' : '0', 'start' => Schedule::toInput($old['start']), 'end' => Schedule::toInput($old['end'])];
        $lockedChanged = isset($posted['locked']) !== ('1' === $was['locked']);
        // Planning is restricted to admins
        $startChanged = $isAdmin && ($posted['start'] ?? '') !== $was['start'];
        $endChanged = $isAdmin && ($posted['end'] ?? '') !== $was['end'];
        if (!$lockedChanged && !$startChanged && !$endChanged) {
            continue;
        }

        $locked = $lockedChanged ? isset($posted['locked']) : $row['locked'];
        $start = $startChanged ? Schedule::fromInput($posted['start'] ?? '') : $old['start'];
        $end = $endChanged ? Schedule::fromInput($posted['end'] ?? '') : $old['end'];

        if (null === $start || null === $end) {
            $errors[] = rex_escape(rex_i18n::rawMsg('maintenance_lock_error_date', $row['label']));
            continue;
        }
        if ('' !== $end && strtotime($end) <= max($now, '' === $start ? 0 : (int) strtotime($start))) {
            $errors[] = rex_escape(rex_i18n::rawMsg('maintenance_lock_error_end', $row['label']));
        }

        [$row['schedule'], $row['locked']] = Schedule::submit($old, $start, $end, $locked);
    }
    unset($row);

    if (!$csrfToken->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif ([] !== $errors) {
        echo rex_view::error(implode('<br>', $errors));
    } else {
        foreach ($rows as $key => $row) {
            if (isset($domains[$key])) {
                $domainStatus[$domains[$key]] = $row['locked'];
                $schedules['domains'][$domains[$key]] = $row['schedule'];
            } else {
                $addon->setConfig('block_' . $key, (int) $row['locked']);
                $schedules[$key] = $row['schedule'];
            }
        }
        if ($yrewrite && [] !== $domains) {
            // Drop domains that no longer exist
            $domainStatus = array_intersect_key($domainStatus, array_flip($domains));
            $schedules['domains'] = array_intersect_key($schedules['domains'] ?? [], array_flip($domains));
            $addon->setConfig('domain_status', $domainStatus);
        }
        $addon->setConfig('schedules', $schedules);
        Maintenance::checkScheduledMaintenance();

        // Reload, so that the menu badges show the new state
        rex_response::sendRedirect(rex_url::currentBackendPage(['saved' => 1], false));
    }
} elseif (rex_get('saved', 'bool')) {
    echo rex_view::success($addon->i18n('maintenance_lock_saved'));
}

$secret = (string) $addon->getConfig('maintenance_secret', '');
$passwordMode = 'password' === $addon->getConfig('authentication_mode');
$silentMode = (bool) $addon->getConfig('silent_mode', false);
$showLinks = !$passwordMode && '' !== $secret;

if ($silentMode && '' === $secret) {
    echo rex_view::warning($addon->i18n('maintenance_lock_silent_warning'));
}

$redirect = static function (string $area) use ($addon, $silentMode): string {
    if ('frontend' === $area && $silentMode) {
        return ' <small class="text-muted">' . $addon->i18n('maintenance_lock_silent') . '</small>';
    }
    $url = (string) $addon->getConfig('redirect_' . $area . '_to_url', '');
    if ('' === $url) {
        return '';
    }
    $title = rex_i18n::rawMsg('maintenance_lock_redirect', $url);

    return ' <a href="' . rex_url::backendPage('maintenance/settings/' . $area) . '" title="' . rex_escape($title) . '">'
        . '<i class="rex-icon fa-share" aria-hidden="true"></i> '
        . '<span class="sr-only">' . rex_escape($title) . '</span>'
        . '<small aria-hidden="true">' . rex_escape((string) (parse_url($url, PHP_URL_HOST) ?: $url)) . '</small></a>';
};

$password = '';
if ($passwordMode && '' !== $secret) {
    $password = '<p><clipboard-copy value="' . rex_escape($secret) . '" class="btn btn-default">'
        . '<i class="rex-icon fa-clone"></i> ' . $addon->i18n('maintenance_copy_password') . '</clipboard-copy></p>';
}

$allLocked = $rows['frontend']['locked'];

$table = static function (string $title, array $rows, bool $withLinks) use ($addon, $isAdmin, $secret, $domains, $allLocked): string {
    $content = '<div class="maintenance-locks-wrapper"><table class="table table-hover maintenance-locks"><thead><tr>';
    $content .= '<th class="maintenance-col-area">' . $title . '</th>';
    foreach (['start', 'end', 'locked', 'status'] as $column) {
        $content .= '<th class="maintenance-col-' . $column . '">' . $addon->i18n('maintenance_lock_col_' . $column) . '</th>';
    }
    $content .= ($withLinks ? '<th class="maintenance-col-link">' . $addon->i18n('maintenance_lock_col_link') . '</th>' : '') . '</tr></thead><tbody>';

    foreach ($rows as $key => $row) {
        $schedule = $row['schedule'];
        $label = rex_escape($row['label']);

        if ($allLocked && isset($domains[$key]) && !$row['locked']) {
            $status = $addon->i18n('maintenance_lock_status_locked_all');
            $class = 'text-danger';
        } elseif ($row['locked']) {
            $status = $addon->i18n('' === $schedule['end'] ? 'maintenance_lock_status_locked' : 'maintenance_lock_status_locked_until');
            $class = 'text-danger';
        } elseif ('' !== $schedule['start']) {
            $status = $addon->i18n('maintenance_lock_status_planned');
            $class = 'text-info';
        } else {
            $status = $addon->i18n('maintenance_lock_status_open');
            $class = 'text-success';
        }

        $content .= '<tr><th scope="row">' . $label;
        $content .= '' === $row['notice'] ? '' : '<br><small class="text-muted maintenance-notice">' . $row['notice'] . '</small>';
        $content .= '</th>';
        foreach (['start', 'end'] as $field) {
            $column = $addon->i18n('maintenance_lock_col_' . $field);
            $content .= '<td data-label="' . $column . '"><input class="form-control" type="datetime-local" name="' . $key . '[' . $field . ']" value="' . Schedule::toInput($schedule[$field]) . '"'
                . ($isAdmin ? '' : ' disabled')
                . ' aria-label="' . rex_escape($column . ': ' . $row['label']) . '"></td>';
        }
        $column = $addon->i18n('maintenance_lock_col_locked');
        $was = $row['was'] ?? ['locked' => $row['locked'] ? '1' : '0', 'start' => Schedule::toInput($schedule['start']), 'end' => Schedule::toInput($schedule['end'])];
        $hidden = '';
        foreach ($was as $field => $value) {
            $hidden .= '<input type="hidden" name="' . $key . '[was_' . $field . ']" value="' . rex_escape($value) . '">';
        }
        $content .= '<td data-label="' . $column . '">' . $hidden . '<input type="checkbox" name="' . $key . '[locked]" value="1"' . ($row['locked'] ? ' checked' : '')
            . ' aria-label="' . rex_escape($column . ': ' . $row['label']) . '"></td>';
        $content .= '<td data-label="' . $addon->i18n('maintenance_lock_col_status') . '"><strong class="' . $class . '">' . $status . '</strong></td>';
        if ($withLinks) {
            $content .= null === $row['url'] ? '<td class="maintenance-empty">' : '<td data-label="' . $addon->i18n('maintenance_lock_col_link') . '">';
            if (null !== $row['url']) {
                $link = $row['url'] . '?maintenance_secret=' . rawurlencode($secret);
                $content .= '<clipboard-copy value="' . rex_escape($link) . '" class="btn btn-default btn-xs">' . $addon->i18n('maintenance_copy') . '</clipboard-copy>';
            }
            $content .= '</td>';
        }
        $content .= '</tr>';
    }

    return $content . '</tbody></table></div>';
};

$fragment = new rex_fragment();
$fragment->setVar('elements', [[
    'field' => '<button class="btn btn-save" type="submit" name="save" value="1">' . rex_i18n::msg('form_save') . '</button>',
]], false);
$buttons = $fragment->parse('core/form/submit.php');

$content = $password;
if (isset($rows['backend'])) {
    $content .= $table($addon->i18n('maintenance_lock_backend') . $redirect('backend'), ['backend' => $rows['backend']], $showLinks);
}
$content .= $table($addon->i18n('maintenance_lock_frontend') . $redirect('frontend'), array_diff_key($rows, ['backend' => true]), $showLinks);

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('body', $content, false);
$fragment->setVar('buttons', $buttons, false);

echo '<form action="' . rex_url::currentBackendPage() . '" method="post">' . $csrfToken->getHiddenField() . $fragment->parse('core/page/section.php') . '</form>';
