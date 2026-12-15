<?php
declare(strict_types=1);

// Apache ErrorDocument 401 (point ErrorDocument 401 at /<instance path>/err/401.php).
// Rendered with PWF like every other PanPlay error screen.
require __DIR__ . '/_page.php';
panplayHttpErrorPage(401);
