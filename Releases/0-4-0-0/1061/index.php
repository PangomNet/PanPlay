<?php
declare(strict_types=1);

require_once __DIR__ . '/engine/runtime-bootstrap.php';
require_once __DIR__ . '/engine/extensions/pwf-slot-loader.php';
require_once __DIR__ . '/engine/theme-catalog.php';
require_once __DIR__ . '/engine/tc/retriever.php';

const PANPLAY_ASSET_VERSION = '1061.1';
const PANPLAY_CHANNEL = 'Milestone 2';
const PWF_VERSION_USED = '0.1.0-alpha.7';
const PWF_COMMIT_USED = '5e30d66';



// Themes come from the manifests of the bundled PWF (see engine/theme-catalog.php).
$themeCatalog = panplayThemeCatalog(__DIR__ . '/rscs/pwf/themes');
$themes = array_map(static fn(array $entry): string => $entry['name'], $themeCatalog);
$languages = [
    'en' => 'English', 'en-us' => 'English (US)', 'en-uk' => 'English (UK)',
    'de' => 'Deutsch', 'de-at' => 'Deutsch (Österreich)', 'de-ch' => 'Deutsch (Schweiz)',
    'fr' => 'Français', 'it' => 'Italiano', 'da' => 'Dansk', 'es' => 'Español',
    'es-mx' => 'Español (México)', 'es-la' => 'Español (Latinoamérica)',
    'es-ar' => 'Español (Argentina)', 'nl' => 'Nederlands', 'nl-be' => 'Nederlands (België)',
    'zh-hans' => '简体中文', 'zh' => '中文', 'hi' => 'हिन्दी',
];

// Same fallback-closure convention already used in engine/runtime-bootstrap.php's
// bluescreen() and engine/extensions/baseaudio/cpm.php: read a key if translated,
// otherwise keep today's German prototype text until that key is filled in for
// every language. This is what lets this rollout happen "Stück für Stück" —
// languages without the new keys yet fall back safely instead of showing nothing.
$t = static function (string $key, string $fallback) use ($lang) {
    return isset($lang[$key]) ? $lang[$key] : $fallback;
};

$theme = panplayResolveTheme($themeCatalog, isset($_GET['theme']) ? (string) $_GET['theme'] : '');
$themeVariant = panplayResolveVariant($themeCatalog, $theme, isset($_GET['variant']) ? (string) $_GET['variant'] : '');
$colorScheme = panplayResolveScheme($themeCatalog, $theme, isset($_GET['scheme']) ? (string) $_GET['scheme'] : '');
$mode = 'none';
$station = '';
$sourceName = $t('shell_no_source', 'Keine Audioquelle ausgewählt');
$streamUrl = '';
$baseaudioMetadata = [];
$runtimeLanguage = strtolower((string) ($language ?? 'de'));
$selectedLanguage = isset($_GET['hl']) && isset($languages[strtolower((string) $_GET['hl'])])
    ? strtolower((string) $_GET['hl'])
    : (isset($languages[$runtimeLanguage]) ? $runtimeLanguage : 'de');

if (isset($_GET['lfmstream'])) {
    $candidate = strtolower(trim((string) $_GET['lfmstream']));
    if (preg_match('/^[a-z0-9_-]{1,80}$/', $candidate) === 1) {
        $mode = 'laut.fm';
        $station = $candidate;
        $sourceName = $station . ' auf laut.fm';
        $streamUrl = 'https://stream.laut.fm/' . rawurlencode($station);
    }
} elseif (isset($_GET['webstream'])) {
    $candidate = str_replace(' ', '%20', trim((string) $_GET['webstream']));
    $scheme = strtolower((string) parse_url($candidate, PHP_URL_SCHEME));
    if (filter_var($candidate, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
        $mode = 'Baseaudio';
        $streamUrl = $candidate;
        $path = (string) parse_url($candidate, PHP_URL_PATH);
        $sourceName = basename($path) !== '' ? rawurldecode(basename($path)) : (string) parse_url($candidate, PHP_URL_HOST);
    }
}

// A source parameter that is present but unusable says what the visitor wants to hear:
// "?lfmstream=" -> pick a laut.fm station, "?webstream=" -> enter a stream address,
// "?localplay" -> play a file from this device. Only those cards are offered then.
$sourceIntent = '';
if ($mode === 'none') {
    if (isset($_GET['lfmstream'])) {
        $sourceIntent = 'laut';
    } elseif (isset($_GET['webstream'])) {
        $sourceIntent = 'web';
    } elseif (isset($_GET['localplay'])) {
        $sourceIntent = 'file';
    }
}
$sourceIntentValue = $sourceIntent === 'laut' ? trim((string) $_GET['lfmstream'])
    : ($sourceIntent === 'web' ? trim((string) $_GET['webstream']) : '');

// Fixed playback interface: no source chooser, no switching. Server-wide via $cfg_source_lock
// (data/storage.php), per link via "?sourcelock=y". A link can lock, never unlock a locked server.
$sourceLockedByServer = !empty($cfg_source_lock);
$sourceLocked = $sourceLockedByServer
    || (isset($_GET['sourcelock']) && in_array(strtolower((string) $_GET['sourcelock']), ['y', 'j', '1', 'yes'], true));
if ($sourceLocked) {
    $sourceIntent = '';
}

// --- TrustCenter bot (engine/tc/retriever.php) ------------------------------
// With a registered instance identity, external laut.fm data and station content
// are fetched by the server as a signing, policy-obeying client (engine/relay.php)
// instead of directly by the browser. Webstream audio always plays directly; the
// laut.fm live stream plays directly unless the visitor opts in (lfmstreambot=y).
$botAvailable = panplayTcHasIdentity();
$lautStreamViaBot = $botAvailable && $mode === 'laut.fm' && $station !== ''
    && isset($_GET['lfmstreambot']) && in_array(strtolower((string) $_GET['lfmstreambot']), ['y', 'j', '1'], true);
$audioSrc = $lautStreamViaBot ? 'engine/relay.php?svc=stream&station=' . rawurlencode($station) : $streamUrl;

// Visualizations (?visual=) and the ambient cover background (?bgart=y). Analyzing audio needs readable
// audio: laut.fm stations answer CORS requests on their station host (the shared stream.laut.fm address
// redirects and does not), other web streams may or may not; the client falls back to plain playback.
$visualIds = ['alchemy', 'battery', 'bars', 'orbs', 'geist', 'boom'];
// Server switch $cfg_visuals (data/storage.php), per link "?visuals=n". A link can switch off, never on again.
$visualsByServer = !isset($cfg_visuals) || !empty($cfg_visuals);
$visualsEnabled = $visualsByServer
    && !(isset($_GET['visuals']) && in_array(strtolower((string) $_GET['visuals']), ['n', 'no', '0', 'off'], true));
$visualAliases = ['wmp9' => 'orbs', 'geiss' => 'geist', 'goom' => 'boom']; // names used by earlier dev builds
$visualRequest = isset($_GET['visual']) ? strtolower((string) $_GET['visual']) : '';
$visualRequest = $visualAliases[$visualRequest] ?? $visualRequest;
$visual = $visualsEnabled && in_array($visualRequest, $visualIds, true) ? $visualRequest : 'off';
// Description marquee above the player bar: server switch $cfg_marquee, per link "?marquee=n".
$marqueeByServer = !isset($cfg_marquee) || !empty($cfg_marquee);
$marqueeEnabled = $marqueeByServer
    && !(isset($_GET['marquee']) && in_array(strtolower((string) $_GET['marquee']), ['n', 'no', '0', 'off'], true));
$bgArt = isset($_GET['bgart']) && in_array(strtolower((string) $_GET['bgart']), ['y', 'j', '1', 'yes'], true);
$audioCrossOrigin = false;
if ($visual !== 'off' && !$lautStreamViaBot && $streamUrl !== '') {
    if ($mode === 'laut.fm' && preg_match('/^[a-z0-9-]{1,63}$/D', $station) === 1) {
        $audioSrc = 'https://' . $station . '.stream.laut.fm/' . $station;
        $audioCrossOrigin = true;
    } elseif ($mode === 'Baseaudio') {
        $audioCrossOrigin = true;
    }
}

// Parameters worth carrying along when the visitor switches source (theme, language, ...).
$sourceKeepParams = array_filter(
    array_diff_key($_GET, array_flip(['lfmstream', 'webstream', 'localplay', 'view', 'lfmstreambot', 'nolfmw', 'playwith', 'currentsongmodal'])),
    'is_scalar'
);

// A laut.fm station the API definitively does not know is an error screen instead of a dead player.
// Unknown/unreachable (null) never blocks: only an explicit 404 does.
if ($mode === 'laut.fm' && $station !== '') {
    require_once __DIR__ . '/engine/extensions/laut/stationcheck.php';
    if (panplayLautStationExists($station) === false) {
        require_once __DIR__ . '/engine/error/error-page.php';
        $missingLead = '<p>' . h(sprintf($t('source_missing_lead', 'Den Sender "%s" gibt es auf laut.fm nicht (mehr).'), $station)) . '</p>';
        $missingDetails = '<p>' . h($t('source_missing_details', 'Der Sendername ist vielleicht falsch geschrieben, oder der Sender wurde beendet oder umbenannt. Prüfe den Link oder suche den Sender neu.')) . '</p>'
            . '<p><code>' . h('lfmstream=' . $station) . '</code></p>';
        panplayRenderErrorPage(
            404,
            $t('source_missing_title', 'Audioquelle nicht gefunden'),
            $missingLead,
            $missingDetails,
            [
                'lang' => (string) $language,
                'tone' => 'warning',
                'action_url' => '?' . http_build_query($sourceLocked ? $sourceKeepParams : $sourceKeepParams + ['view' => 'source', 'lfmstream' => ''], '', '&', PHP_QUERY_RFC3986),
                'action_label' => $sourceLocked ? $t('compat_back', 'Zurück') : $t('source_missing_button', 'Sender suchen'),
                'detail_label' => $t('error_details_label', 'Technische Details'),
            ]
        );
    }
}

// --- Language: core $lang comes from engine/lang_loader.php (already loaded by
// engine/runtime-bootstrap.php at the top of this file). Every extension keeps
// its own language files (PanPlay's established decentralized i18n model, see
// engine/extensions/laut/extension.init.php for how the legacy interface does
// this) — so the PWF shell loads the active extension's own $ext_lang here too,
// instead of duplicating extension-specific strings into the core files.
$ext_lang = [];
$extLangFolder = panplayExtensionFolder($mode);
if ($extLangFolder !== null) {
    $extLangCandidate = __DIR__ . '/engine/extensions/' . $extLangFolder . '/lang/' . $language . '.php';
    if (!is_file($extLangCandidate)) {
        $extLangCandidate = __DIR__ . '/engine/extensions/' . $extLangFolder . '/lang/de.php';
    }
    if (is_file($extLangCandidate)) {
        require $extLangCandidate;
    }
}
$et = static function (string $key, string $fallback) use ($ext_lang) {
    return isset($ext_lang[$key]) ? $ext_lang[$key] : $fallback;
};
if ($mode === 'laut.fm' && $station !== '') {
    $sourceName = $station . ' ' . $et('station_source_suffix', 'auf laut.fm');
}
$allViewLabels = [
    'player' => 'Player',
    'history' => $et('trackhistory_navbar_title', 'Titelhistorie'),
    'schedule' => trim($et('sendeplan_navbar_title', 'Sendeplan')),
    'station' => $et('stationinfo_tab_title', 'Senderinfo'),
    'fileinfo' => trim($et('stationinfo_navbar_title', 'Über Audioquelle')),
    'share' => $t('share_heading', 'Teilen'),
    'nowplaying' => $t('settingspanel_laut_currentsongmodal', 'Aktueller Titel'),
    'playwith' => $et('playwith_navbar_title', 'Player wechseln'),
    'settings' => $t('settingspanel_modal_title', 'Einstellungen'),
    'about' => $t('about', 'Über'),
    'source' => $t('source_tab_label', 'Quelle wählen'),
    'song' => $et('song_detail_heading', 'Titeldetails'),
];

if ($mode === 'Baseaudio' && $streamUrl !== '') {
    require_once __DIR__ . '/engine/extensions/baseaudio/cpm.php';
    panplayCpmEnforceBaseaudio($streamUrl);
    require_once __DIR__ . '/engine/extensions/baseaudio/metadata.php';
    $baseaudioMetadata = panplayBaseaudioReadMetadata($streamUrl);
    if (!empty($baseaudioMetadata['title'])) {
        $sourceName = (string) $baseaudioMetadata['title'];
    }
}

function panplayFlagEnabled(string $name, bool $default = true): bool
{
    if (!isset($_GET[$name])) {
        return $default;
    }
    return !in_array(strtolower((string) $_GET[$name]), ['n', 'no', '0', 'false'], true);
}

$hideLautWindows = isset($_GET['nolfmw']) && in_array(strtolower((string) $_GET['nolfmw']), ['y', 'j'], true);
$primaryViews = ['player' => $allViewLabels['player']];
$extensionViews = panplayLoadPwfSlot($mode, 'navigation', compact('allViewLabels', 'hideLautWindows'), []);
if (is_array($extensionViews)) {
    foreach ($extensionViews as $id => $label) {
        if (is_string($id) && is_string($label)) {
            $primaryViews[$id] = $label;
        }
    }
}
$showPlayWith = $streamUrl !== '' && (!$hideLautWindows || $mode !== 'laut.fm') && panplayFlagEnabled('playwith');
$showNowPlaying = $streamUrl !== '' && (!$hideLautWindows || $mode !== 'laut.fm') && panplayFlagEnabled('currentsongmodal');
$availableViews = array_fill_keys(array_keys($primaryViews), true);
$availableViews['share'] = true;
if (!$sourceLocked) $availableViews['source'] = true;
$availableViews['settings'] = true;
$availableViews['about'] = true;
if ($showPlayWith) $availableViews['playwith'] = true;
if ($showNowPlaying) $availableViews['nowplaying'] = true;
$requestedView = isset($_GET['view']) ? (string) $_GET['view'] : ($mode === 'none' && !$sourceLocked ? 'source' : 'player');
$view = isset($availableViews[$requestedView]) ? $requestedView : 'player';

/** Small inline icon (24x24, stroke style) for tabs and header actions. */
function panplayIcon(string $name): string
{
    static $paths = [
        'player' => '<path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/>',
        'history' => '<path d="M4 12a8 8 0 1 0 2.4-5.7"/><path d="M4 4v4h4"/><path d="M12 8v4l3 2"/>',
        'schedule' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'station' => '<path d="M5 9a9 9 0 0 1 14 0M8 12a5 5 0 0 1 8 0"/><circle cx="12" cy="16" r="1.6"/><path d="M12 18v3"/>',
        'fileinfo' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><circle cx="12" cy="7.5" r=".6"/>',
        'share' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6M8.2 13.2l7.6 3.6"/>',
        'source' => '<circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 5 5"/>',
        'playwith' => '<path d="M4 8h13M13.5 4.5 17 8l-3.5 3.5"/><path d="M20 16H7M10.5 12.5 7 16l3.5 3.5"/>',
        'visual' => '<path d="M5 20V12M10 20V5M15 20V9M20 20V14"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }
    return '<svg class="pwf-icon panplay-view-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths[$name] . '</svg>';
}

function panplayUrl(string $targetView): string
{
    $query = $_GET;
    $query['view'] = $targetView;
    return '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
}
function selectedView(string $candidate, string $current): string { return $candidate === $current ? ' aria-current="page"' : ''; }
function hiddenView(string $candidate, string $current): string { return $candidate === $current ? '' : ' hidden'; }
function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function metadataText(array $metadata, string $key): string
{
    $value = $metadata[$key] ?? '';
    return is_scalar($value) ? trim((string) $value) : '';
}
function metadataRow(string $label, array $metadata, string $key, string $suffix = ''): void
{
    $value = metadataText($metadata, $key);
    if ($value !== '') echo '<div><dt>' . h($label) . '</dt><dd>' . h($value . $suffix) . '</dd></div>';
}

$baseTitle = metadataText($baseaudioMetadata, 'title') ?: $sourceName;
$baseArtist = metadataText($baseaudioMetadata, 'artist');
$baseArtwork = metadataText($baseaudioMetadata, 'artwork_data_uri');
// Strings panplay.js needs at runtime (playback status, share panel, current-
// song facts). JS has no direct access to $lang/$ext_lang, so these are handed
// through the same bootstrap JSON the "labels" key already uses for view names.
$clientI18n = [
    'playingStatus' => $t('playback_playing_status', 'Wiedergabe läuft'),
    'pausedStatus' => $t('playback_paused_status', 'Pausiert'),
    'connectingStatus' => $t('playback_connecting_status', 'Verbindung wird aufgebaut'),
    'errorStatus' => $t('playback_error_status', 'Audioquelle nicht erreichbar'),
    'startFailedStatus' => $t('playback_start_failed_status', 'Wiedergabe konnte nicht gestartet werden'),
    'shareNativeButton' => $t('share_native_button', 'Teilen'),
    'shareCopyLink' => $t('share_copy_link', 'Link kopieren'),
    'shareLinkCopied' => $t('share_link_copied', 'Link kopiert'),
    'sharePageIntentText' => $t('share_page_intent_text', 'Diesen Player mit PanPlay öffnen.'),
    'shareTrackIntentPrefix' => $t('share_track_intent_prefix', 'Ich höre gerade'),
    'shareTrackIntentSuffix' => $t('share_track_intent_suffix', 'mit PanPlay.'),
    'lastfmSearchLinkLabel' => $et('current_song_lastfm_link', 'Auf Last.fm suchen'),
    'factAlbumLabel' => $t('fact_album_label', 'Album'),
    'factGenreLabel' => $t('fact_genre_label', 'Genre'),
    'factDurationLabel' => $t('fact_duration_label', 'Dauer'),
    'factYearLabel' => $t('fact_year_label', 'Jahr'),
    'factFormatLabel' => $t('fact_format_label', 'Format'),
    'factCodecLabel' => $t('fact_codec_label', 'Codec'),
    'factStartedLabel' => $t('fact_started_label', 'Gestartet'),
    'factEndsLabel' => $t('fact_ends_label', 'Endet'),
    'pauseActionLabel' => $t('pause_action_label', 'Wiedergabe pausieren'),
    'playActionLabel' => $t('play_action_label', 'Wiedergabe starten'),
    'unmuteActionLabel' => $t('unmute_action_label', 'Ton einschalten'),
    'muteActionLabel' => $t('mute_action_label', 'Stummschalten'),
    'volumeLabel' => $t('volume_label', 'Lautstärke'),
    'stationDescriptionFallback' => $et('station_description_fallback', 'Für diesen Sender ist keine Beschreibung hinterlegt.'),
    'stationDataUnavailableStatus' => $et('station_data_unavailable_status', 'Senderdaten derzeit nicht erreichbar'),
    'stationFormatPrefix' => $et('station_format_prefix', 'Format'),
    'stationListenersSuffix' => $et('station_listeners_suffix', 'Hörer'),
    'stationRankPrefix' => $et('station_rank_prefix', 'Rang'),
    'artworkAltPrefix' => $t('artwork_alt_prefix', 'Bild zu'),
    'sourceSearchEmpty' => $t('source_search_empty', 'Keine Sender gefunden.'),
    'sourceSearchError' => $t('source_search_error', 'Die Suche ist gerade nicht erreichbar.'),
    'sourceFileUnsupported' => $t('source_file_unsupported', 'Dieses Dateiformat kann der Browser nicht abspielen.'),
    'sourceFileHint' => $t('source_file_hint', 'Die Datei wird nur in diesem Browser abgespielt und nicht hochgeladen. Nach dem Neuladen der Seite ist sie weg.'),
    'songAddedLabel' => $et('song_detail_added', 'Zu laut.fm hinzugefügt'),
    'songLastfmTrackLabel' => $et('song_detail_lastfm_track', 'Titel auf Last.fm ansehen'),
    'songLastfmArtistLabel' => $et('song_detail_lastfm_artist', 'Interpret auf Last.fm'),
    'visualUnavailable' => $t('visual_unavailable', 'Visualisierungen werden von diesem Browser nicht unterstützt.'),
    'visualSynthetic' => $t('visual_synthetic', 'Diese Quelle erlaubt keine Audio-Analyse: die Visualisierung läuft auf einem Ersatzsignal.'),
    'sourceLocalLabel' => $t('source_local_label', 'Lokale Datei'),
];
$extensionModule = panplayLoadPwfSlot($mode, 'client', [], '');
$clientThemes = [];
foreach ($themeCatalog as $themeId => $themeEntry) {
    $clientThemes[$themeId] = [
        'scheme' => $themeEntry['scheme'],
        'variants' => array_map(
            static fn(array $variant): array => ['id' => $variant['id'], 'label' => panplayVariantLabel($variant, $selectedLanguage)],
            $themeEntry['variants']
        ),
    ];
}
$clientConfig = [
    'relay' => ['enabled' => $botAvailable, 'url' => 'engine/relay.php'],
    'visuals' => [
        'visual' => $visual,
        'bgArt' => $bgArt,
        'presets' => $visualsEnabled ? $visualIds : [],
        'names' => [
            'off' => $t('visual_off', 'Aus'),
            'alchemy' => $t('visual_alchemy', 'Alchemie'),
            'battery' => $t('visual_battery', 'Batterie'),
            'bars' => $t('visual_bars', 'Streifen und Wellen'),
            'orbs' => $t('visual_orbs', 'Orbs'),
            'geist' => 'Geist',
            'boom' => 'Boom',
        ],
    ],
    'themes' => $clientThemes,
    'labels' => $allViewLabels,
    'i18n' => $clientI18n,
    'mode' => $mode,
    'station' => $station,
    'streamUrl' => $streamUrl,
    'sourceName' => $sourceName,
    'baseaudio' => $baseaudioMetadata,
    'extensionModule' => is_string($extensionModule) ? $extensionModule : '',
];
$clientConfigJson = json_encode($clientConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<!doctype html>
<html lang="<?= h((string) $language) ?>" data-pwf-theme="<?= h($theme) ?>"<?= $themeVariant !== '' ? ' data-pwf-theme-variant="' . h($themeVariant) . '"' : '' ?> data-pwf-color-scheme="<?= h($colorScheme) ?>" data-pwf-contrast="standard" data-pwf-motion="auto">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>PanPlay <?= h((string) $pro_version) ?> <?= h((string) $pro_version_name) ?></title>
    <link rel="icon" type="image/png" href="rscs/favicons/favicon.png">
    <link rel="stylesheet" href="rscs/pwf/pwf.css">
    <link id="panplay-theme-stylesheet" rel="stylesheet" href="rscs/pwf/themes/<?= h($theme) ?>.css?v=<?= PANPLAY_ASSET_VERSION ?>">
    <link rel="stylesheet" href="rscs/css/pangom.css">
    <link rel="stylesheet" href="rscs/css/panplay.css?v=<?= PANPLAY_ASSET_VERSION ?>">
</head>
<body class="pwf-app" data-pwf-accent="teal" data-pwf-layout-mode="wide" data-panplay-view="<?= h($view) ?>" data-panplay-mode="<?= h($mode) ?>" data-panplay-station="<?= h($station) ?>" data-panplay-source="<?= h($sourceName) ?>" data-panplay-stream="<?= h($streamUrl) ?>">
<a class="pwf-skip-link" href="#main"><?= h($t('shell_skip_to_content', 'Zum Inhalt springen')) ?></a>
<header class="pwf-app__header"><div class="pwf-app__header-inner">
    <div class="pwf-app__header-primary">
        <?php panplayLoadPwfSlot($mode, 'brand', compact('station')); ?>
        <nav class="pwf-app__tabs" aria-label="<?= h($t('shell_areas_label', 'PanPlay Bereiche')) ?>">
            <?php foreach ($primaryViews as $id => $label): ?><a class="pwf-app__tab" href="<?= h(panplayUrl($id)) ?>" data-panplay-route="<?= h($id) ?>"<?= selectedView($id, $view) ?>><?= panplayIcon($id) ?><span><?= h($label) ?></span></a><?php endforeach; ?>
        </nav>
        <details class="pwf-app__mobile-pages"><summary><span class="pwf-app__mobile-current" data-panplay-mobile-label><?= h($view === 'player' ? ($mode === 'laut.fm' ? $station : ($mode === 'Baseaudio' ? $baseTitle : $allViewLabels['player'])) : $allViewLabels[$view]) ?></span><span class="pwf-app__mobile-disclosure" aria-hidden="true"></span></summary><nav class="pwf-app__mobile-menu" aria-label="<?= h($t('shell_areas_mobile_label', 'PanPlay Bereiche mobil')) ?>">
            <?php foreach ($primaryViews as $id => $label): ?><a href="<?= h(panplayUrl($id)) ?>" data-panplay-route="<?= h($id) ?>"><?= panplayIcon($id) ?><span><?= h($label) ?></span></a><?php endforeach; ?>
            <hr class="panplay-mobile-menu-divider">
            <a href="<?= h(panplayUrl('share')) ?>" data-panplay-route="share"><?= panplayIcon('share') ?><span><?= h($allViewLabels['share']) ?></span></a>
            <?php if (!$sourceLocked): ?><a href="<?= h(panplayUrl('source')) ?>" data-panplay-route="source"><?= panplayIcon('source') ?><span><?= h($allViewLabels['source']) ?></span></a><?php endif; ?>
            <?php if ($showPlayWith): ?><a href="<?= h(panplayUrl('playwith')) ?>" data-panplay-route="playwith"><?= panplayIcon('playwith') ?><span><?= h($allViewLabels['playwith']) ?></span></a><?php endif; ?>
            <a href="<?= h(panplayUrl('settings')) ?>" data-panplay-route="settings"><?= h($allViewLabels['settings']) ?></a>
            <a href="<?= h(panplayUrl('about')) ?>" data-panplay-route="about"><?= h($t('about', 'Über') . ' PanPlay') ?></a>
        </nav></details>
    </div>
    <nav class="pwf-app__actions" aria-label="<?= h($t('shell_tools_label', 'Werkzeuge')) ?>">
        <?php if ($showPlayWith): ?><a class="pwf-app__action" href="<?= h(panplayUrl('playwith')) ?>" data-panplay-route="playwith" title="<?= h($allViewLabels['playwith']) ?>" aria-label="<?= h($allViewLabels['playwith']) ?>"><?= panplayIcon('playwith') ?></a><?php endif; ?>
        <a class="pwf-app__action" href="<?= h(panplayUrl('share')) ?>" data-panplay-route="share" title="<?= h($allViewLabels['share']) ?>" aria-label="<?= h($allViewLabels['share']) ?>"><?= panplayIcon('share') ?></a>
        <?php if (!$sourceLocked): ?><a class="pwf-app__action" href="<?= h(panplayUrl('source')) ?>" data-panplay-route="source" title="<?= h($allViewLabels['source']) ?>" aria-label="<?= h($allViewLabels['source']) ?>"><?= panplayIcon('source') ?></a><?php endif; ?>
        <a class="pwf-app__action" href="<?= h(panplayUrl('settings')) ?>" data-panplay-route="settings" title="<?= h($allViewLabels['settings']) ?>" aria-label="<?= h($allViewLabels['settings']) ?>"><svg class="pwf-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9.8 2 .5 2.2c.5.2 1 .4 1.4.8l2-1 2.3 2.3-1 2c.3.4.6.9.7 1.4l2.3.5v3.2l-2.3.5c-.1.5-.4 1-.7 1.4l1 2-2.3 2.3-2-1c-.4.3-.9.6-1.4.7L9.8 22H6.6l-.5-2.3a7 7 0 0 1-1.4-.7l-2 1-2.3-2.3 1-2a7 7 0 0 1-.7-1.4L-1.6 13.8v-3.2l2.3-.5c.1-.5.4-1 .7-1.4l-1-2 2.3-2.3 2 1c.4-.3.9-.6 1.4-.7L6.6 2h3.2ZM8.2 8.4a3.8 3.8 0 1 0 0 7.6 3.8 3.8 0 0 0 0-7.6Z" transform="translate(4 -0.2) scale(.92)" fill="currentColor" stroke="none"/></svg></a>
        <a class="pwf-app__action panplay-about-action" href="<?= h(panplayUrl('about')) ?>" data-panplay-route="about" title="<?= h($t('about', 'Über') . ' PanPlay') ?>" aria-label="<?= h($t('about', 'Über') . ' PanPlay') ?>"><span aria-hidden="true">♪ Pan<span>Play</span></span></a>
    </nav>
</div></header>

<main class="pwf-app__main" id="main">
    <div class="panplay-stage-background" data-panplay-background aria-hidden="true"></div>
    <div class="pwf-app__stage"><div class="pwf-app__content">
        <section class="panplay-view panplay-player-view" data-panplay-view-panel="player"<?= hiddenView('player', $view) ?>>
            <?php if ($visualsEnabled): ?><div class="panplay-visual-controls" data-panplay-visual-controls>
                <label class="panplay-visual-picker" title="<?= h($t('visual_cycle_label', 'Visualisierung wählen')) ?>"><?= panplayIcon('visual') ?><select class="pwf-select" data-panplay-visual-select aria-label="<?= h($t('visual_cycle_label', 'Visualisierung wählen')) ?>"><?php foreach ($clientConfig['visuals']['names'] as $visualId => $visualName): ?><option value="<?= h($visualId) ?>"<?= $visual === $visualId ? ' selected' : '' ?>><?= h($visualName) ?></option><?php endforeach; ?></select></label>
                <p class="pwf-hint" role="status" data-panplay-visual-note hidden></p>
            </div><?php endif; ?>
            <div class="panplay-player-scroll"><div class="panplay-player-box">
                <?php panplayLoadPwfSlot($mode, 'player-before'); ?>
                <div class="panplay-now-playing__art" data-panplay-art><img data-panplay-cover alt=""<?= $baseArtwork === '' ? ' hidden' : ' src="' . h($baseArtwork) . '"' ?>><span data-panplay-cover-fallback<?= $baseArtwork !== '' ? ' hidden' : '' ?> aria-hidden="true">♪</span></div>
                <div class="panplay-now-playing__copy"><h1 data-panplay-title><?= h($mode === 'Baseaudio' ? $baseTitle : $sourceName) ?></h1><p data-panplay-artist><?= h($mode === 'Baseaudio' ? ($baseArtist ?: 'Baseaudio') : ($streamUrl === '' ? $t('shell_open_with_source', 'Öffne PanPlay mit einer Audioquelle.') : $t('shell_preparing_source', 'Audioquelle wird vorbereitet.'))) ?></p><span class="panplay-visually-hidden" data-panplay-playback-status aria-live="polite"><?= h($t('shell_ready_status', 'Bereit')) ?></span></div>
                <?php panplayLoadPwfSlot($mode, 'player-after', compact('et')); ?>
            </div></div>
        </section>

        <?php panplayLoadPwfSlot($mode, 'history', compact('primaryViews', 'view', 'allViewLabels', 'et')); ?>
        <?php panplayLoadPwfSlot($mode, 'schedule', compact('primaryViews', 'view', 'allViewLabels', 'et')); ?>
        <?php panplayLoadPwfSlot($mode, 'station', compact('primaryViews', 'view', 'et')); ?>

        <?php panplayLoadPwfSlot($mode, 'fileinfo', compact('view', 'allViewLabels', 'et', 'baseTitle', 'baseArtwork', 'baseaudioMetadata', 'streamUrl')); ?>

        <?php if ($showNowPlaying): ?><section class="panplay-view pwf-content-section panplay-current-view" data-panplay-view-panel="nowplaying"<?= hiddenView('nowplaying', $view) ?>><button class="panplay-current-view__close" type="button" data-panplay-close-current aria-label="<?= h($t('close', 'Schließen')) ?>"><svg class="pwf-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button><div class="pwf-section-heading"><h1><?= h($allViewLabels['nowplaying']) ?></h1></div><div class="panplay-current-detail"><div class="panplay-file-art"><img data-panplay-current-art alt="" hidden><span data-panplay-current-art-fallback aria-hidden="true">♪</span></div><div><h2 data-panplay-current-title><?= h($mode === 'Baseaudio' ? $baseTitle : $sourceName) ?></h2><p class="panplay-current-artist" data-panplay-current-artist><?= h($baseArtist ?: $mode) ?></p><dl class="panplay-facts" data-panplay-current-facts></dl><div class="panplay-link-row"><a class="pwf-button" data-panplay-current-lastfm target="_blank" rel="noopener noreferrer" hidden><?= h($et('current_song_lastfm_link', 'Auf Last.fm suchen')) ?></a></div></div></div></section><?php endif; ?>

        <?php if (!$sourceLocked): ?>
        <?php
        $showCard = static fn(string $card): bool => $sourceIntent === '' || $sourceIntent === $card;
        $chooserHeading = match ($sourceIntent) {
            'laut' => $t('source_heading_laut', 'laut.fm-Sender wählen'),
            'web' => $t('source_heading_web', 'Stream-Adresse eingeben'),
            'file' => $t('source_heading_file', 'Datei wählen'),
            default => $t('source_heading', 'Audioquelle wählen'),
        };
        $chooserIntro = match ($sourceIntent) {
            'laut' => $t('source_intent_laut', 'Es wurde ein laut.fm-Sender angefordert, aber keiner angegeben. Suche dir einen Sender aus:'),
            'web' => $t('source_intent_web', 'Es wurde ein Webstream angefordert, aber die Adresse fehlt oder ist ungültig. Gib die Adresse ein:'),
            'file' => $t('source_file_hint', 'Die Datei wird nur in diesem Browser abgespielt und nicht hochgeladen. Nach dem Neuladen der Seite ist sie weg.'),
            default => $t('source_intro', 'Suche einen laut.fm-Sender, gib eine Stream-Adresse ein oder spiele eine Datei von deinem Gerät ab.'),
        };
        ?>
        <section class="panplay-view pwf-content-section panplay-source-view<?= $sourceIntent !== '' ? ' panplay-source-view--single' : '' ?>" data-panplay-view-panel="source" data-panplay-source-chooser<?= hiddenView('source', $view) ?>>
            <div class="pwf-section-heading"><h1><?= h($chooserHeading) ?></h1></div>
            <p class="panplay-source-intro"><?= h($chooserIntro) ?></p>
            <div class="panplay-source-grid">
                <?php if ($showCard('laut')): ?>
                <section class="pwf-panel panplay-source-card panplay-source-card--search" aria-labelledby="panplay-source-search-title">
                    <h2 class="pwf-panel__title" id="panplay-source-search-title"><?= h($t('source_search_title', 'laut.fm-Sender suchen')) ?></h2>
                    <label class="pwf-field" for="panplay-source-search"><span class="pwf-label"><?= h($t('source_search_label', 'Sendername, Genre oder Stichwort')) ?></span>
                        <input class="pwf-input" id="panplay-source-search" type="search" minlength="2" maxlength="60" autocomplete="off" spellcheck="false" value="<?= h($sourceIntent === 'laut' ? $sourceIntentValue : '') ?>" data-panplay-source-search></label>
                    <p class="pwf-hint" role="status" aria-live="polite" data-panplay-source-search-status></p>
                    <ul class="panplay-source-results" data-panplay-source-results></ul>
                </section>
                <?php endif; ?>
                <?php if ($showCard('web') || $showCard('file')): ?>
                <div class="panplay-source-side">
                <?php if ($showCard('web')): ?>
                <section class="pwf-panel panplay-source-card" aria-labelledby="panplay-source-url-title">
                    <h2 class="pwf-panel__title" id="panplay-source-url-title"><?= h($t('source_url_title', 'Stream-Adresse')) ?></h2>
                    <form method="get" action="" class="panplay-source-form">
                        <?php foreach ($sourceKeepParams as $keepName => $keepValue): ?><input type="hidden" name="<?= h((string) $keepName) ?>" value="<?= h((string) $keepValue) ?>"><?php endforeach; ?>
                        <label class="pwf-field" for="panplay-source-url"><span class="pwf-label"><?= h($t('source_url_label', 'Adresse einer Audiodatei oder eines Webstreams')) ?></span>
                            <input class="pwf-input" id="panplay-source-url" name="webstream" type="url" inputmode="url" placeholder="https://" pattern="https?://.+" required value="<?= h($sourceIntent === 'web' ? $sourceIntentValue : '') ?>" aria-describedby="panplay-source-url-hint"></label>
                        <span class="pwf-hint" id="panplay-source-url-hint"><?= h($t('source_url_hint', 'Beginnt mit http:// oder https://.')) ?></span>
                        <button class="pwf-button pwf-button--primary" type="submit"><?= h($t('source_url_button', 'Abspielen')) ?></button>
                    </form>
                </section>
                <?php endif; ?>
                <?php if ($showCard('file')): ?>
                <section class="pwf-panel panplay-source-card" aria-labelledby="panplay-source-file-title">
                    <h2 class="pwf-panel__title" id="panplay-source-file-title"><?= h($t('source_file_title', 'Datei von diesem Gerät')) ?></h2>
                    <label class="pwf-field" for="panplay-source-file"><span class="pwf-label"><?= h($t('source_file_label', 'Audiodatei auswählen')) ?></span>
                        <input class="pwf-input" id="panplay-source-file" type="file" accept="audio/*,.mp3,.m4a,.aac,.ogg,.oga,.opus,.flac,.wav,.weba" aria-describedby="panplay-source-file-hint" data-panplay-source-file></label>
                    <p class="pwf-hint" id="panplay-source-file-hint" role="status" data-panplay-source-file-status><?= h($t('source_file_hint', 'Die Datei wird nur in diesem Browser abgespielt und nicht hochgeladen. Nach dem Neuladen der Seite ist sie weg.')) ?></p>
                </section>
                <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php if ($sourceIntent !== ''): ?><p class="panplay-source-more"><a href="<?= h('?' . http_build_query($sourceKeepParams + ['view' => 'source'], '', '&', PHP_QUERY_RFC3986)) ?>"><?= h($t('source_more_label', 'Weitere Quellen anzeigen')) ?></a></p><?php endif; ?>
        </section>
        <?php endif; ?>

        <section class="panplay-view pwf-content-section" data-panplay-view-panel="share"<?= hiddenView('share', $view) ?>><div class="pwf-section-heading"><h1><?= h($allViewLabels['share']) ?></h1></div><div class="panplay-share-grid"><section class="pwf-panel"><h2><?= h($t('share_page_heading', 'Diesen Player teilen')) ?></h2><p><?= h($t('share_page_desc', 'Teile diese PanPlay-Seite mit der ausgewählten Audioquelle.')) ?></p><div class="panplay-share-actions" data-panplay-share-actions="page"></div></section><section class="pwf-panel" data-panplay-track-share><h2><?= h($t('share_track_heading', 'Aktuellen Titel teilen')) ?></h2><p data-panplay-share-track-label><?= h($mode === 'Baseaudio' ? trim($baseArtist . ' - ' . $baseTitle, ' -') : $t('share_track_loading', 'Titelinformationen werden geladen.')) ?></p><div class="panplay-share-actions" data-panplay-share-actions="track"></div></section></div></section>

        <?php if ($showPlayWith): ?><section class="panplay-view pwf-content-section" data-panplay-view-panel="playwith"<?= hiddenView('playwith', $view) ?>><div class="pwf-section-heading"><h1><?= h($allViewLabels['playwith']) ?></h1></div><p><?= h($t('switch_player_desc', 'Öffne diese Audioquelle in einem anderen Dienst oder Abspielprogramm.')) ?></p><div class="panplay-service-grid" data-panplay-service-links><a class="pwf-button" href="<?= h($streamUrl) ?>" target="_blank" rel="noopener noreferrer"><?= h($t('direct_stream_url_label', 'Direkte Stream-URL')) ?></a></div></section><?php endif; ?>

        <section class="panplay-view pwf-content-section" data-panplay-view-panel="settings"<?= hiddenView('settings', $view) ?>><div class="pwf-section-heading"><h1><?= h($allViewLabels['settings']) ?></h1></div><form class="panplay-settings-panel" data-panplay-settings-form>
            <fieldset class="pwf-panel panplay-settings-group"><legend><?= h($t('settings_lang_theme_legend', 'Sprache und Theme')) ?></legend><label class="pwf-field"><span class="pwf-label"><?= h($t('settingspanel_lang_title', 'Sprache')) ?></span><select class="pwf-select" name="hl"><?php foreach ($languages as $id => $name): ?><option value="<?= h($id) ?>"<?= $id === $selectedLanguage ? ' selected' : '' ?>><?= h($name) ?></option><?php endforeach; ?></select></label><label class="pwf-field"><span class="pwf-label"><?= h($t('settingspanel_theme_title', 'Theme')) ?></span><select class="pwf-select" name="theme" data-panplay-theme-select><?php foreach ($themes as $id => $name): ?><option value="<?= h($id) ?>"<?= $id === $theme ? ' selected' : '' ?>><?= h($name) ?></option><?php endforeach; ?></select></label><label class="pwf-field" data-panplay-variant-field<?= $themeCatalog[$theme]['variants'] === [] ? ' hidden' : '' ?>><span class="pwf-label"><?= h($t('settings_theme_variant_label', 'Variante')) ?></span><select class="pwf-select" name="variant" data-panplay-variant-select><?php foreach ($themeCatalog[$theme]['variants'] as $variant): ?><option value="<?= h($variant['id']) ?>"<?= $variant['id'] === $themeVariant ? ' selected' : '' ?>><?= h(panplayVariantLabel($variant, $selectedLanguage)) ?></option><?php endforeach; ?></select></label><label class="pwf-field"><span class="pwf-label"><?= h($t('settings_color_scheme_label', 'Farbschema')) ?></span><select class="pwf-select" name="scheme" data-panplay-scheme-select><option value="light"<?= $colorScheme === 'light' ? ' selected' : '' ?>><?= h($t('settings_color_scheme_light', 'Hell')) ?></option><option value="dark"<?= $colorScheme === 'dark' ? ' selected' : '' ?>><?= h($t('settings_color_scheme_dark', 'Dunkel')) ?></option><option value="auto"<?= $colorScheme === 'auto' ? ' selected' : '' ?>><?= h($t('settings_color_scheme_auto', 'Automatisch')) ?></option></select></label></fieldset>
            <fieldset class="pwf-panel panplay-settings-group"><legend><?= h($t('settings_display_legend', 'Darstellung')) ?></legend>
                <label class="pwf-check"><input type="checkbox" name="bgart" value="y"<?= $bgArt ? ' checked' : '' ?>><span><?= h($t('settings_bgart_label', 'Cover als weichgezeichneten, schwingenden Hintergrund anzeigen')) ?></span></label>
                <?php if ($marqueeByServer ?? true): ?><label class="pwf-check"><input type="checkbox" name="marquee" value="y"<?= $marqueeEnabled ? ' checked' : '' ?>><span><?= h($t('settings_marquee_label', 'Senderbeschreibung als Laufschrift über der Player-Leiste anzeigen')) ?></span></label><?php endif; ?>
                <?php if ($visualsByServer): ?><label class="pwf-check"><input type="checkbox" name="visuals" value="y"<?= $visualsEnabled ? ' checked' : '' ?>><span><?= h($t('settings_visuals_enabled_label', 'Visualisierungen anbieten (Auswahl im Player)')) ?></span></label>
                <label class="pwf-field"><span class="pwf-label"><?= h($t('settings_visual_label', 'Visualisierung')) ?></span><select class="pwf-select" name="visual"><option value=""<?= $visual === 'off' ? ' selected' : '' ?>><?= h($t('visual_off', 'Aus')) ?></option><?php foreach ($clientConfig['visuals']['names'] as $visualId => $visualName): if ($visualId === 'off') continue; ?><option value="<?= h($visualId) ?>"<?= $visual === $visualId ? ' selected' : '' ?>><?= h($visualName) ?></option><?php endforeach; ?></select></label><?php endif; ?>
            </fieldset>
            <?php if (!$sourceLockedByServer): ?><fieldset class="pwf-panel panplay-settings-group"><legend><?= h($allViewLabels['source']) ?></legend><label class="pwf-check"><input type="checkbox" name="sourcelock" value="y"<?= $sourceLocked ? ' checked' : '' ?>><span><?= h($t('settings_source_lock_label', 'Quellenwahl sperren: feste Wiedergabe-Oberfläche ohne Quellen-Dialog')) ?></span></label></fieldset><?php endif; ?>
            <fieldset class="pwf-panel panplay-settings-group panplay-shortcuts"><legend><?= h($t('shortcuts_legend', 'Tastaturkürzel')) ?></legend><dl class="panplay-shortcut-list">
                <div><dt><kbd>K</kbd> <kbd>␣</kbd></dt><dd><?= h($t('shortcuts_play', 'Wiedergabe / Pause')) ?></dd></div>
                <div><dt><kbd>M</kbd></dt><dd><?= h($t('shortcuts_mute', 'Ton aus / an')) ?></dd></div>
                <div><dt><kbd>↑</kbd> <kbd>↓</kbd></dt><dd><?= h($t('shortcuts_volume', 'Lauter / leiser')) ?></dd></div>
                <div><dt><kbd>←</kbd> <kbd>→</kbd> <kbd>J</kbd> <kbd>L</kbd></dt><dd><?= h($t('shortcuts_seek', '5 / 10 Sekunden zurück oder vor (nur Dateien)')) ?></dd></div>
                <div><dt><kbd>0</kbd>–<kbd>9</kbd> <kbd>Pos1</kbd></dt><dd><?= h($t('shortcuts_jump', 'An eine Stelle der Datei springen')) ?></dd></div>
            </dl></fieldset>
            <?php panplayLoadPwfSlot($mode, 'settings', compact('t', 'et', 'streamUrl', 'allViewLabels', 'hideLautWindows', 'cfg_panplay_cpm', 'cfg_panplay_cpm_by_cdn', 'botAvailable', 'lautStreamViaBot')); ?>
            <div class="panplay-settings-actions"><button class="pwf-button pwf-button--primary" type="submit"><?= h($t('apply', 'Anwenden')) ?></button></div>
        </form></section>

        <section class="panplay-view pwf-content-section panplay-about-view" data-panplay-view-panel="about"<?= hiddenView('about', $view) ?>><div class="panplay-about-brand"><div class="panplay-logo">♪ Pan<span>Play</span></div><p><?= h($t('shell_tagline', 'Der HTML5-Audioplayer')) ?></p></div><?php if (!empty($is_prerelase)): ?><div class="pwf-status pwf-status--warning panplay-about-warning"><strong><?= h($t('about_prerelease_warning_title', 'Instabile Vorabversion')) ?>:</strong> <?= h($t('about_warning_desc', 'Dieser Build dient der Entwicklung und ist nicht für den produktiven Einsatz bestimmt.')) ?></div><?php endif; ?><dl class="panplay-facts"><div><dt><?= h($t('about_version_label', 'Version')) ?></dt><dd><?= h((string) $pro_version) ?> <?= h((string) $pro_version_name) ?> · <?= PANPLAY_CHANNEL ?> [Build <?= h((string) $pro_buildversion) ?>]</dd></div><div><dt><?= h($t('about_stand_label', 'Stand')) ?></dt><dd><?= h((string) $pro_releasedate) ?></dd></div><div><dt><?= h($t('about_license_owner_is', 'Lizenziert an')) ?></dt><dd><a href="<?= h((string) $pro_eula_vendor_link) ?>" target="_blank" rel="noopener noreferrer"><?= h((string) $pro_eula_vendor) ?></a><small><?= h((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?></small></dd></div><div><dt><?= h($t('about_license_label', 'Lizenz')) ?></dt><dd><a href="<?= h((string) $pro_license_url) ?>" target="_blank" rel="noopener noreferrer"><?= h((string) $pro_license) ?></a></dd></div><div><dt><?= h($t('about_extension_label', 'Erweiterung')) ?></dt><dd><?= h($mode === 'laut.fm' ? 'laut.fm' : ($mode === 'Baseaudio' ? 'Baseaudio' : $t('about_extension_none', 'Keine'))) ?></dd></div><div><dt>Pangom Web Framework</dt><dd><?= PWF_VERSION_USED ?> · Commit <?= PWF_COMMIT_USED ?></dd></div></dl><nav class="panplay-about-links" aria-label="<?= h($t('about_legal_nav_label', 'Dokumentation und Rechtliches')) ?>"><a href="https://play.pangom.net/documentation/?ver=<?= h((string) $pro_version) ?>" target="_blank" rel="noopener noreferrer"><?= h($t('about_documentation_p2', 'Dokumentation')) ?></a><a href="<?= h((string) $privacy_url) ?>" target="_blank" rel="noopener noreferrer"><?= h($t('about_legal_p2', 'Datenschutz')) ?></a><a href="<?= h((string) $impress_url) ?>" target="_blank" rel="noopener noreferrer"><?= h($t('about_legal_p4', 'Impressum')) ?></a><a href="<?= h((string) $pro_eula_link) ?>" target="_blank" rel="noopener noreferrer"><?= h($t('about_legal_p6', 'Nutzungsbedingungen')) ?></a></nav></section>
    </div></div>
</main>

<?php if ($marqueeEnabled): ?><div class="pwf-app__framework-divider panplay-marquee" data-panplay-marquee role="region" aria-label="<?= h($t('marquee_label', 'Beschreibung')) ?>" hidden><span class="panplay-marquee__viewport"><span class="panplay-marquee__track" data-panplay-marquee-track></span></span></div><?php endif; ?>
<?php panplayLoadPwfSlot($mode, 'live-strip'); ?>
<div class="panplay-seek" data-panplay-seek hidden><span class="panplay-seek__time" data-panplay-seek-current>0:00</span><label class="panplay-visually-hidden" for="panplay-seek"><?= h($t('seek_label', 'Position im Titel')) ?></label><input id="panplay-seek" class="pwf-range" type="range" min="0" max="1000" step="1" value="0" data-panplay-seek-range><span class="panplay-seek__time" data-panplay-seek-total>0:00</span></div>
<footer class="pwf-app__footer panplay-transport"><div class="pwf-app__footer-inner">
    <button class="panplay-transport__meta" type="button" data-panplay-open-current<?= !$showNowPlaying ? ' disabled' : '' ?>><span class="panplay-transport__art"><img data-panplay-transport-art alt=""<?= $baseArtwork === '' ? ' hidden' : ' src="' . h($baseArtwork) . '"' ?>><span data-panplay-transport-art-fallback<?= $baseArtwork !== '' ? ' hidden' : '' ?> aria-hidden="true">♪</span></span><span><strong><span class="panplay-swing"><span class="panplay-swing__in" data-panplay-transport-title><?= h($mode === 'Baseaudio' ? $baseTitle : ($station ?: $sourceName)) ?></span></span></strong><small><span class="panplay-swing"><span class="panplay-swing__in" data-panplay-transport-artist><?= h($mode === 'Baseaudio' ? ($baseArtist ?: 'Baseaudio') : ($mode === 'laut.fm' ? 'laut.fm' : '')) ?></span></span></small></span></button>
    <div class="panplay-transport__desktop-controls">
        <div class="panplay-transport__controls"><button class="panplay-transport__button" type="button" data-panplay-play aria-label="<?= h($t('play_action_label', 'Wiedergabe starten')) ?>"<?= $streamUrl === '' ? ' disabled' : '' ?>><svg class="pwf-icon" data-panplay-icon-play viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/></svg><svg class="pwf-icon" data-panplay-icon-pause viewBox="0 0 24 24" aria-hidden="true" hidden><path d="M7 5h4v14H7zm6 0h4v14h-4z" fill="currentColor" stroke="none"/></svg></button><button class="panplay-transport__button" type="button" data-panplay-cast aria-label="<?= h($t('cast_action_label', 'Auf Google Cast-Gerät wiedergeben')) ?>" title="Google Cast" hidden><svg class="pwf-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 18v3h3a3 3 0 0 0-3-3Zm0-4v2a5 5 0 0 1 5 5h2a7 7 0 0 0-7-7Zm0-4v2a9 9 0 0 1 9 9h2A11 11 0 0 0 2 10Zm3-7a3 3 0 0 0-3 3v2h2V6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-4v2h4a3 3 0 0 0 3-3V6a3 3 0 0 0-3-3Z" fill="currentColor" stroke="none"/></svg></button></div>
        <div class="panplay-transport__volume"><button class="panplay-transport__volume-button" type="button" data-panplay-mute aria-label="<?= h($t('mute_action_label', 'Stummschalten')) ?>"<?= $streamUrl === '' ? ' disabled' : '' ?>><svg class="pwf-icon" data-panplay-icon-volume viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9H4Zm11.5.1v5.8a4 4 0 0 0 0-5.8Zm0-3.3v2.1a6 6 0 0 1 0 8.2v2.1a8 8 0 0 0 0-12.4Z" fill="currentColor" stroke="none"/></svg><svg class="pwf-icon" data-panplay-icon-muted viewBox="0 0 24 24" aria-hidden="true" hidden><path d="M4 9v6h4l5 4V5L8 9H4Zm12.2 1.4L18.6 8 20 9.4 17.6 12l2.4 2.6-1.4 1.4-2.4-2.4-2.4 2.4-1.4-1.4 2.4-2.6-2.4-2.6L13.8 8Z" fill="currentColor" stroke="none"/></svg></button><label class="panplay-visually-hidden" for="panplay-volume"><?= h($t('volume_label', 'Lautstärke')) ?></label><input id="panplay-volume" class="pwf-range" type="range" min="0" max="1" step="0.05" value="0.5" data-panplay-volume<?= $streamUrl === '' ? ' disabled' : '' ?>></div>
    </div>
    <div class="panplay-transport__mobile-controls">
        <button class="panplay-transport__button" type="button" data-panplay-play aria-label="<?= h($t('play_action_label', 'Wiedergabe starten')) ?>"<?= $streamUrl === '' ? ' disabled' : '' ?>><svg class="pwf-icon" data-panplay-icon-play viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor" stroke="none"/></svg><svg class="pwf-icon" data-panplay-icon-pause viewBox="0 0 24 24" aria-hidden="true" hidden><path d="M7 5h4v14H7zm6 0h4v14h-4z" fill="currentColor" stroke="none"/></svg></button>
        <button class="panplay-transport__button" type="button" data-panplay-cast aria-label="<?= h($t('cast_action_label', 'Auf Google Cast-Gerät wiedergeben')) ?>" title="Google Cast" hidden><svg class="pwf-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 18v3h3a3 3 0 0 0-3-3Zm0-4v2a5 5 0 0 1 5 5h2a7 7 0 0 0-7-7Zm0-4v2a9 9 0 0 1 9 9h2A11 11 0 0 0 2 10Zm3-7a3 3 0 0 0-3 3v2h2V6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-4v2h4a3 3 0 0 0 3-3V6a3 3 0 0 0-3-3Z" fill="currentColor" stroke="none"/></svg></button>
        <div class="panplay-mobile-volume"><button class="panplay-transport__volume-button" type="button" data-panplay-mobile-volume-toggle aria-expanded="false" aria-controls="panplay-mobile-volume" aria-label="<?= h($t('volume_label', 'Lautstärke')) ?>"<?= $streamUrl === '' ? ' disabled' : '' ?>><svg class="pwf-icon" data-panplay-icon-volume viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9H4Zm11.5.1v5.8a4 4 0 0 0 0-5.8Zm0-3.3v2.1a6 6 0 0 1 0 8.2v2.1a8 8 0 0 0 0-12.4Z" fill="currentColor" stroke="none"/></svg><svg class="pwf-icon" data-panplay-icon-muted viewBox="0 0 24 24" aria-hidden="true" hidden><path d="M4 9v6h4l5 4V5L8 9H4Zm12.2 1.4L18.6 8 20 9.4 17.6 12l2.4 2.6-1.4 1.4-2.4-2.4-2.4 2.4-1.4-1.4 2.4-2.6-2.4-2.6L13.8 8Z" fill="currentColor" stroke="none"/></svg></button><div class="panplay-mobile-volume__panel" id="panplay-mobile-volume" hidden><label class="panplay-visually-hidden" for="panplay-mobile-volume-range"><?= h($t('volume_label', 'Lautstärke')) ?></label><input id="panplay-mobile-volume-range" class="pwf-range" type="range" min="0" max="1" step="0.05" value="0.5" data-panplay-volume<?= $streamUrl === '' ? ' disabled' : '' ?>></div></div>
    </div>
    <audio id="panplay-audio" preload="none"<?= $audioCrossOrigin ? ' crossorigin="anonymous"' : '' ?><?= $audioSrc !== '' ? ' src="' . h($audioSrc) . '"' : '' ?>></audio>
</div></footer>
<script id="panplay-bootstrap" type="application/json"><?= $clientConfigJson ?: '{}' ?></script>
<?php if ($streamUrl !== ''): ?><script src="rscs/vendor/castjs/cast.min.js" defer></script><?php endif; ?>
<script type="module" src="rscs/javascript/panplay-entry.js?v=<?= PANPLAY_ASSET_VERSION ?>"></script>
</body></html>
