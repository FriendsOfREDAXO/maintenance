<?php

$type = 'backend' === rex_get('type', 'string') && rex::requireUser()->isAdmin() ? 'backend' : 'frontend';

ob_clean();

$fragment = new rex_fragment();
echo $fragment->parse('maintenance/' . $type . '.php');
exit;
