<?php

/**
 * Pangom Digital Services - Browser Compatibility Check 2026
 * Legacy bypass: ?lgc=on
 * Forced legacy test mode: ?lgc=netscape
 */

$userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
$legacyMode = isset($_GET['lgc']) ? $_GET['lgc'] : '';
$legacyBypass = ($legacyMode === 'on');
$forceLegacyFailure = ($legacyMode === 'netscape');

// Definition der Inkompatibilitäts-Schwellenwerte (Stand 2026)
// Browser mit Versionen kleiner oder gleich dieser Werte werden abgelehnt.
$incompatibleBrowsers = [
    'MSIE'     => 11,  // Internet Explorer (alle Versionen)
    'Trident'  => 7,   // IE 11 Core
    'Edge'     => 44,  // Legacy Edge (HTML-basiert)
    'Edg'      => 90,  // Chromium Edge
    'Vivaldi'  => 4,   // Ältere Vivaldi Versionen
    'OPR'      => 70,  // Opera (Chromium-basiert)
    'Opera'    => 65,  // Altes Opera
    'Firefox'  => 85,  // Firefox (älter als 2021/2022)
    'Chrome'   => 85,  // Chrome
    'Safari'   => 13,  // Safari (macOS/iOS)
];

$compatible = !$forceLegacyFailure;
$detectedBrowser = "Unknown";
$detectedVersion = 0;

// Der Check wird nur ausgeführt, wenn der Legacy-Bypass (lgc=on) NICHT aktiv ist.
if (!$legacyBypass && !$forceLegacyFailure) {
    // Präzisere Prüfung der Browser-Hierarchie
    // Wir prüfen erst die spezifischen (Vivaldi, Edge), dann die Basis-Engines (Chrome, Safari).
    foreach ($incompatibleBrowsers as $browser => $minVersion) {
        if (stripos($userAgent, $browser) !== false) {
            // Extrahiere die Versionsnummer
            $pattern = '/(?i)' . $browser . '[\/ ]?([0-9]+)/';
            if (preg_match($pattern, $userAgent, $matches)) {
                $detectedVersion = (int)$matches[1];
                $detectedBrowser = $browser;

                if ((int)$matches[1] <= $minVersion) {
                    $compatible = false;
                    break;
                }
            }
        }
    }

    // Spezielle Prüfung für Brave (da Brave oft keinen eigenen UA-String sendet)
    if ($compatible && stripos($userAgent, 'Chrome') !== false && stripos($userAgent, 'Brave') !== false) {
        // Falls Brave identifiziert wird, aber Chrome-Version zu alt ist
        if (preg_match('/Chrome\/([0-9]+)/', $userAgent, $matches)) {
            if ((int)$matches[1] <= 85) {
                $compatible = false;
            }
        }
    }
}

if ($forceLegacyFailure) {
    $detectedBrowser = 'Netscape';
    $detectedVersion = 4;
}

function getDetectedBrowserHelpUrl($detectedBrowser, $userAgent) {
    if ($detectedBrowser === 'Firefox') {
        return ['Firefox', 'https://www.mozilla.org/firefox/'];
    }

    if ($detectedBrowser === 'Edg' || $detectedBrowser === 'Edge') {
        return ['Microsoft Edge', 'https://www.microsoft.com/edge/'];
    }

    if ($detectedBrowser === 'Vivaldi') {
        return ['Vivaldi', 'https://vivaldi.com/'];
    }

    if ($detectedBrowser === 'OPR' || $detectedBrowser === 'Opera') {
        return ['Opera', 'https://www.opera.com/'];
    }

    // Chrome user agents are also used as a base by Edge, Opera, and Vivaldi.
    if (
        $detectedBrowser === 'Chrome' &&
        stripos($userAgent, 'Edg/') === false &&
        stripos($userAgent, 'OPR/') === false &&
        stripos($userAgent, 'Opera') === false &&
        stripos($userAgent, 'Vivaldi/') === false
    ) {
        return ['Google Chrome', 'https://www.google.com/chrome/'];
    }

    if ($detectedBrowser === 'Safari' && stripos($userAgent, 'Chrome/') === false) {
        return ['Safari', 'https://support.apple.com/safari'];
    }

    return null;
}

if (!$compatible) {
    $compatText = function ($key, $fallback) use ($lang) {
        return isset($lang[$key]) ? $lang[$key] : $fallback;
    };

    $detectedLabel = trim($detectedBrowser . ' ' . $detectedVersion);
    if ($detectedLabel === 'Unknown 0') {
        $detectedLabel = 'Unknown';
    }

    $detectedBrowserHelp = getDetectedBrowserHelpUrl($detectedBrowser, $userAgent);
    $detectedBrowserHelpHtml = '';
    if ($detectedBrowserHelp !== null) {
        $detectedBrowserHelpHtml =
            ' · <a target="_blank" rel="noopener" href="' . htmlspecialchars($detectedBrowserHelp[1], ENT_QUOTES, 'UTF-8') . '">' .
            htmlspecialchars($compatText('compat_detected_browser_link', 'Open the website for your detected browser') . ' (' . $detectedBrowserHelp[0] . ')', ENT_QUOTES, 'UTF-8') .
            '</a>';
    }

    $esc = static function ($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    };

    $reasonDescription =
        '<p>' . $esc($compatText('compat_sub_headline', 'The requested content is not supported by your device or software.')) . '</p>' .
        '<p>' . $esc($compatText('compat_desc_1', 'This website provides its content to a broad audience, supporting even older browsers.')) . ' ' .
        $esc($compatText('compat_desc_2', 'However, your current software is classified as highly incompatible and insecure. Therefore, the content was not delivered.')) . '</p>' .
        '<p><b>' . $esc($compatText('compat_recommended_action', 'Recommended action')) . '</b><br>' .
        $esc($compatText('compat_recommended_desc', 'Please use modern browser software to access this PanPlay instance.')) . '</p>' .
        '<p><a target="_blank" rel="noopener" href="https://browser.pangom.net/">' . $esc($compatText('compat_more_help', 'More help and background information')) . '</a>' .
        ' · <a target="_blank" rel="noopener" href="https://www.mozilla.org/firefox/">Firefox</a>' .
        ' · <a target="_blank" rel="noopener" href="https://www.microsoft.com/edge/">Microsoft Edge</a>' .
        ' · <a target="_blank" rel="noopener" href="https://vivaldi.com/">Vivaldi</a>' .
        $detectedBrowserHelpHtml . '</p>';

    $reasonDetails =
        '<p><b>' . $esc($compatText('compat_ts_title', 'Troubleshooting Information')) . '</b><br>' .
        $esc($compatText('compat_ts_desc', 'The system identified the following technical details:')) . '</p>' .
        '<p>' . $esc($compatText('compat_detected_browser', 'Detected Browser')) . ': <code>' . $esc($detectedLabel) . '</code><br>' .
        $esc($compatText('compat_user_agent', 'Full User Agent String')) . ': <code>' . $esc($userAgent) . '</code><br>' .
        '<code>ERR_BLOCKED_BY_SERVER</code></p>';

    bluescreen(
        403,
        $compatText('compat_headline', 'Content not supported!'),
        $reasonDescription,
        $reasonDetails
    );
}

// Ab hier beginnt der reguläre Inhalt für moderne Browser
?>
