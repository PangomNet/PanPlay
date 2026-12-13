<?php
declare(strict_types=1);

/**
 * Shared renderer for the web server's own 401/403/404 documents.
 * Reuses the language, theme and error-screen code of the PanPlay engine.
 */
function panplayHttpErrorPage(int $code): never
{
    require_once dirname(__DIR__) . '/engine/runtime-bootstrap.php';
    require_once dirname(__DIR__) . '/engine/error/error-page.php';

    global $lang, $language, $copyowner, $copyowner_url;
    $text = static fn(string $key, string $fallback): string => isset($lang[$key]) ? (string) $lang[$key] : $fallback;

    $operator = '<a href="' . htmlspecialchars((string) $copyowner_url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">' .
        htmlspecialchars((string) $copyowner, ENT_QUOTES, 'UTF-8') . '</a>';

    $titles = [
        401 => $text('err_title_401', 'Sign-in required'),
        403 => $text('err_title_403', 'Access denied'),
        404 => $text('err_title_404', 'Page not found'),
    ];
    $leads = [
        401 => $text('err_lead_401', 'This page needs successful verification. Check your login details or contact the webmaster.'),
        403 => $text('err_lead_403', 'This resource is reserved for the server and its webmaster. Visitors do not have access here.'),
        404 => $text('err_lead_404', 'We could not find what you were looking for. Check the address for typing errors or go back to PanPlay.'),
    ];

    panplayRenderErrorPage(
        $code,
        $titles[$code] ?? 'Error',
        '<p>' . htmlspecialchars($leads[$code] ?? '', ENT_QUOTES, 'UTF-8') . '</p>',
        '',
        [
            'lang' => (string) $language,
            'tone' => $code === 404 ? '' : 'warning',
            'action_label' => $text('error_back_label', 'Back to PanPlay'),
            'operator_html' => $operator,
        ]
    );
}
