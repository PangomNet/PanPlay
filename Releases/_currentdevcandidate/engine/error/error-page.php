<?php
declare(strict_types=1);

/**
 * PanPlay error screens, rendered with the Pangom Web Framework.
 *
 * One centered card on the themed page background, deliberately without
 * navigation or footer: the page is shown for server exceptions, blocked
 * content, unsupported browsers and the web server's 401/403/404 documents.
 *
 * Works from any script depth (index.php, engine/*, err/*): asset URLs are
 * computed from the running script, not from the request URL. A small inline
 * stylesheet keeps the card readable in browsers too old for the framework —
 * exactly the audience of the compatibility screen.
 */

/** Relative-to-site URL prefix of the release root, e.g. "/app/0-4-0-0/1060/". */
function panplayErrorRootUrl(): string
{
    $root = realpath(dirname(__DIR__, 2));
    $script = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $depth = 0;
    if ($root !== false && $script !== false) {
        $root = str_replace('\\', '/', $root);
        $script = str_replace('\\', '/', $script);
        if (str_starts_with($script, $root . '/')) {
            $depth = substr_count(substr($script, strlen($root) + 1), '/');
        }
    }
    $directory = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
    for ($i = 0; $i < $depth; $i++) {
        $directory = rtrim(str_replace('\\', '/', dirname($directory === '' ? '/' : $directory)), '/');
    }
    return $directory . '/';
}

/** Plain-language status text for the codes PanPlay actually emits. */
function panplayErrorStatusText(int $code): string
{
    return [
        400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden', 404 => 'Not Found',
        410 => 'Gone', 451 => 'Unavailable For Legal Reasons',
        500 => 'Internal Server Error', 502 => 'Bad Gateway', 503 => 'Service Unavailable',
    ][$code] ?? 'Error';
}

/**
 * Render and send the error screen, then stop.
 *
 * $leadHtml and $detailsHtml are trusted HTML from the calling PanPlay code
 * (already escaped where they contain external data); $title is plain text.
 *
 * @param array{lang?: string, tone?: string, action_url?: string, action_label?: string, operator_html?: string, detail_label?: string, noindex?: bool} $options
 */
function panplayRenderErrorPage(int $code, string $title, string $leadHtml, string $detailsHtml = '', array $options = []): never
{
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $root = panplayErrorRootUrl();

    // Theme: honour ?theme= / ?scheme= like the player does, fall back to the default.
    require_once dirname(__DIR__) . '/theme-catalog.php';
    $catalog = panplayThemeCatalog(dirname(__DIR__, 2) . '/rscs/pwf/themes');
    $theme = panplayResolveTheme($catalog, isset($_GET['theme']) ? (string) $_GET['theme'] : '');
    $variant = panplayResolveVariant($catalog, $theme, isset($_GET['variant']) ? (string) $_GET['variant'] : '');
    $scheme = panplayResolveScheme($catalog, $theme, isset($_GET['scheme']) ? (string) $_GET['scheme'] : '');

    $tone = $options['tone'] ?? ($code >= 500 ? 'danger' : ($code === 404 || $code === 410 ? '' : 'warning'));
    $language = $escape((string) ($options['lang'] ?? 'en'));
    $statusText = panplayErrorStatusText($code);
    $name = $GLOBALS['pro_version_name'] ?? '';
    $version = $GLOBALS['pro_version'] ?? '';
    $build = $GLOBALS['pro_buildversion'] ?? '';
    $release = trim('PanPlay ' . $version . ' ' . $name . ($build !== '' ? ' [Build ' . $build . ']' : ''));

    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
    }

    $actionUrl = $options['action_url'] ?? $root;
    $actionLabel = $options['action_label'] ?? 'Open PanPlay';
    $operator = (string) ($options['operator_html'] ?? '');
    $detailLabel = (string) ($options['detail_label'] ?? 'Technical details');

    echo '<!doctype html>', "\n";
    echo '<html lang="', $language, '" data-pwf-theme="', $escape($theme), '"',
        $variant !== '' ? ' data-pwf-theme-variant="' . $escape($variant) . '"' : '',
        ' data-pwf-color-scheme="', $escape($scheme), '" data-pwf-contrast="standard" data-pwf-motion="auto">', "\n";
    echo '<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">',
        '<meta name="robots" content="noindex, nofollow">',
        '<title>', $escape($code . ' ' . $statusText . ' – ' . $title), ' · PanPlay</title>',
        '<link rel="icon" type="image/png" href="', $escape($root), 'rscs/favicons/favicon.png">',
        '<link rel="stylesheet" href="', $escape($root), 'rscs/pwf/pwf.css">',
        '<link rel="stylesheet" href="', $escape($root), 'rscs/pwf/themes/', $escape($theme), '.css">';
    echo <<<'CSS'
<style>
html,body{margin:0;min-height:100%}
body{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:1.5rem;box-sizing:border-box}
.panplay-error{width:100%;max-width:40rem}
.panplay-error__card{overflow:hidden}
.panplay-error__head{display:flex;align-items:center;gap:.75rem}
.panplay-error__code{font-weight:700;font-variant-numeric:tabular-nums}
.panplay-error__brand{margin-left:auto;opacity:.8;font-size:.9rem}
.panplay-error__title{margin:0 0 .75rem;line-height:1.25}
.panplay-error__lead{line-height:1.55}
.panplay-error a:not(.pwf-button){color:inherit;text-decoration:underline}
.panplay-error__lead p{margin:0 0 .75rem}
.panplay-error__details{margin-top:1.1rem;padding-top:.9rem;font-size:.92rem;line-height:1.55;border-top:1px solid rgba(128,128,128,.35)}
.panplay-error__details summary{cursor:pointer;font-weight:600}
.panplay-error__details code{display:inline-block;max-width:100%;overflow-wrap:anywhere;word-break:break-word;white-space:pre-wrap;font-size:.86em}
.panplay-error__foot{display:flex;flex-wrap:wrap;gap:.75rem 1rem;align-items:center;justify-content:space-between;font-size:.88rem}
.panplay-error__operator{opacity:.85}
/* Browsers too old for the framework (the audience of the compatibility screen) get plain, readable colors. */
@supports not (color: light-dark(white, black)) {
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#eef0f3;color:#1b1e24}
.panplay-error__card{border:1px solid #b9bec7;border-radius:.75rem;background:#fff}
.panplay-error__head,.panplay-error__body,.panplay-error__foot{padding:.9rem 1.25rem}
.panplay-error__head{border-bottom:1px solid #d5d8de}
.panplay-error__foot{border-top:1px solid #d5d8de}
.panplay-error__title{font-size:1.6rem}
.panplay-error__button{display:inline-block;padding:.5rem 1rem;border-radius:.5rem;border:1px solid #1b1e24;color:#1b1e24;text-decoration:none;font-weight:600}
a{color:#0b57b0}
}
</style>
CSS;
    echo '</head><body>', "\n";
    echo '<main class="panplay-error" id="main">',
        '<article class="pwf-card panplay-error__card"', $tone !== '' ? ' data-pwf-tone="' . $escape($tone) . '"' : '', ' aria-labelledby="panplay-error-title">',
        '<header class="pwf-card__header panplay-error__head">',
        '<span class="pwf-badge', $tone === 'danger' ? ' pwf-badge--danger' : ($tone === 'warning' ? ' pwf-badge--warning' : ' pwf-badge--info'), ' panplay-error__code">', (int) $code, '</span>',
        '<span>', $escape($statusText), '</span>',
        '<span class="panplay-error__brand">♪ PanPlay</span>',
        '</header>',
        '<div class="pwf-card__body panplay-error__body">',
        '<h1 class="pwf-card__title panplay-error__title" id="panplay-error-title">', $escape($title), '</h1>',
        '<div class="pwf-card__text panplay-error__lead">', $leadHtml, '</div>';
    if (trim($detailsHtml) !== '') {
        echo '<details class="panplay-error__details"><summary>', $escape($detailLabel), '</summary><div>', $detailsHtml, '</div></details>';
    }
    echo '</div>',
        '<footer class="pwf-card__footer panplay-error__foot">',
        '<a class="pwf-button pwf-button--primary panplay-error__button" href="', $escape($actionUrl), '">', $escape($actionLabel), '</a>',
        '<span class="panplay-error__operator">', $operator !== '' ? $operator : $escape($release), '</span>',
        '</footer></article></main>', "\n", '</body></html>';
    exit;
}
