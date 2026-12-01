<?php

date_default_timezone_set('Europe/Berlin');

require __DIR__ . '/RexAddonStub.php';
require __DIR__ . '/../lib/DomainNames.php';
require __DIR__ . '/../lib/Schedule.php';
require __DIR__ . '/../lib/Maintenance.php';

class_alias(RexAddonStub::class, 'rex_addon');
