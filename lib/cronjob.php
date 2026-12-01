<?php

/**
 * @package redaxo\maintenance
 */

use FriendsOfREDAXO\Maintenance\Maintenance;

// Nur laden wenn cronjob Addon existiert und verfügbar ist
if (!rex_addon::exists('cronjob') || !rex_addon::get('cronjob')->isAvailable()) {
    return;
}

class rex_cronjob_scheduled_maintenance extends rex_cronjob
{
    public function execute()
    {
        Maintenance::checkScheduledMaintenance();

        return true;
    }

    public function getTypeName()
    {
        return rex_i18n::msg('maintenance_cronjob_scheduled_name');
    }

    public function getParamFields()
    {
        return [];
    }
}
