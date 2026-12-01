<?php
// reload current frontend page html button
?>
<div class="maintenance-reload">
    <a href="<?= rex_escape(rex_server('REQUEST_URI', 'string', '')) ?>" class="maintenance-btn">Reload</a>
</div>
