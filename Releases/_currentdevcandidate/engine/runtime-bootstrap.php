<?php
/**
 * PanPlay core runtime bootstrap without interface output.
 *
 * index.php (the PWF interface) includes this file before rendering the
 * document. The former Bootstrap interface (engine/init.php) was removed in
 * 0.4.0.0 Foxglove; its last release is Everlasting, Releases/0-1-1-0/1030.
 */

require_once __DIR__ . '/../data/storage.php';

if (!empty($cfg_debug_mode)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

require_once __DIR__ . '/lang_loader.php';

if (!function_exists('bluescreen')) {
    /**
     * Show a PanPlay error screen (PWF card, no navigation/footer) and stop.
     *
     * $blus_reason is the plain-text headline, $blus_reason_desc trusted HTML
     * for the visible explanation, $blus_details optional trusted HTML shown
     * in a collapsed "technical details" section.
     */
    function bluescreen($blus_error_code = 500, $blus_reason = null, $blus_reason_desc = null, $blus_details = null)
    {
        global $copyowner, $copyowner_url, $lang, $language;

        $text = static function ($key, $fallback) use ($lang) {
            return isset($lang[$key]) ? $lang[$key] : $fallback;
        };

        if (!is_numeric($blus_error_code)) {
            $blus_reason_desc = $blus_reason;
            $blus_reason = $blus_error_code;
            $blus_error_code = 500;
        }

        $blus_error_code = (int) $blus_error_code;
        if ($blus_error_code < 100 || $blus_error_code > 599) {
            $blus_error_code = 500;
        }
        $blus_reason = $blus_reason === null || $blus_reason === '' ? 'Unhandled exception' : (string) $blus_reason;

        require_once __DIR__ . '/error/error-page.php';

        $operatorLink = '<a href="' . htmlspecialchars((string) $copyowner_url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">' .
            htmlspecialchars((string) $copyowner, ENT_QUOTES, 'UTF-8') . '</a>';

        panplayRenderErrorPage(
            $blus_error_code,
            $blus_reason,
            (string) ($blus_reason_desc ?? ''),
            (string) ($blus_details ?? ''),
            [
                'lang' => (string) $language,
                'action_label' => $text('error_back_label', 'Back to PanPlay'),
                'detail_label' => $text('error_details_label', 'Technical details'),
                'operator_html' => sprintf(
                    $text('bluescreen_operator_hint', 'If the problem persists, inform the server operator (%s).'),
                    $operatorLink
                ),
            ]
        );
    }
}

if (!empty($cfg_compat_check) || (isset($_GET['lgc']) && $_GET['lgc'] === 'netscape')) {
    require __DIR__ . '/checks/compatcheck.php';
}

$attributionHashBase =
    $pp_pro_engine_name .
    $pp_pro_copyright .
    $pp_pro_license .
    $pp_pro_license_url .
    $pp_pro_company .
    $pp_pro_company_url;

if (hash('sha256', $attributionHashBase) !== $pp_pro_attribution_hash) {
    bluescreen(
        500,
        'Invalid PanPlay core attribution',
        'This PanPlay instance is misconfigured. Required core attribution data has been changed or removed.'
    );
}
