<?php
declare(strict_types=1);

// Apache ErrorDocument 404 (point ErrorDocument 404 at /<instance path>/err/404.php).
// Rendered with PWF like every other PanPlay error screen.
require __DIR__ . '/_page.php';
panplayHttpErrorPage(404);
