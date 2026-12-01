<?php

/**
 * Idempotent config migration, included by install.php, update.php and once by boot.php.
 * Runs with the old classes during an installer update, so only core APIs may be used here.
 */
$addon = rex_addon::get('maintenance');

if ((bool) $addon->getConfig('all_domains_locked', false)) {
    $addon->setConfig('block_frontend', 1);
}
$addon->removeConfig('all_domains_locked');

// Old plans are dropped, they were only applied by a cronjob and could now lock or unlock unexpectedly
$addon->removeConfig('scheduled_start');
$addon->removeConfig('scheduled_end');

// Only merge existing texts, a new installation gets the default of package.yml
if (!$addon->hasConfig('maintenance_frontend_text') && ($addon->hasConfig('maintenance_text_de') || $addon->hasConfig('maintenance_text_en'))) {
    $addon->setConfig('maintenance_frontend_text', implode(' / ', array_filter([
        trim((string) $addon->getConfig('maintenance_text_de', '')),
        trim((string) $addon->getConfig('maintenance_text_en', '')),
    ], static fn (string $text) => '' !== $text)));
}

$addon->removeConfig('allowed_domains');
$addon->removeConfig('allowed_yrewrite_domains');
