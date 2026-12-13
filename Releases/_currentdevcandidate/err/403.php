<?php
declare(strict_types=1);

// Apache ErrorDocument 403 (point ErrorDocument 403 at /<instance path>/err/403.php).
// Rendered with PWF like every other PanPlay error screen.
require __DIR__ . '/_page.php';
panplayHttpErrorPage(403);
