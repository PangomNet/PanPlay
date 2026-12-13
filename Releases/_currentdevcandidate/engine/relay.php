<?php
declare(strict_types=1);

/**
 * Same-origin relay for external requests, performed by the TrustCenter client
 * ("the bot", engine/tc/retriever.php).
 *
 * The browser asks this file instead of laut.fm or a station website. The server
 * then retrieves the resource as a registered, policy-obeying, signing client.
 * Only fixed services with strict allow-lists exist; this is deliberately not a
 * general proxy.
 *
 *   ?svc=status                      is the bot available? (JSON)
 *   ?svc=laut&station=X&path=/Y      laut.fm station API (JSON, short server cache)
 *   ?svc=lautsearch&q=TEXT           laut.fm station search (JSON, short server cache)
 *   ?svc=rich&site=https://host/     station website's /playercontent.md
 *   ?svc=stream&station=X            laut.fm live stream audio (opt-in, see below)
 *
 * The live stream is NOT relayed unless the visitor has switched on the laut.fm
 * module's "Route live stream through the bot" option, because holding a PHP
 * process per listener is slower than playing the stream directly. Webstream
 * (Baseaudio) audio is never relayed.
 */

require_once __DIR__ . '/tc/retriever.php';

const PANPLAY_RELAY_LAUT_PATHS = [
    '' => 60,
    '/current_song' => 8,
    '/last_songs' => 15,
    '/schedule' => 300,
    '/listeners' => 20,
];
const PANPLAY_RELAY_JSON_MAX_BYTES = 1048576;
const PANPLAY_RELAY_RICH_MAX_BYTES = 524288;
const PANPLAY_RELAY_STREAM_MAX_REDIRECTS = 3;

function panplayRelayJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function panplayRelayFail(string $reason, int $status): never
{
    panplayRelayJson(['ok' => false, 'reason' => $reason], $status);
}

/** Map a failed bot fetch to an HTTP status the client can act on. 451 means "the central policy forbids it" — never retried directly. */
function panplayRelayFetchFailure(array $result): never
{
    if ($result['error'] === 'policy-blocked') {
        panplayRelayFail('policy-blocked', 451);
    }
    if ($result['status'] === 404) {
        panplayRelayFail('not-found', 404);
    }
    panplayRelayFail($result['error'] !== '' ? $result['error'] : 'upstream-' . $result['status'], 502);
}

/**
 * Tiny file cache so many listeners do not each hit the origin.
 *
 * @param callable(): array{status: int, type: string, body: string}|null $producer
 * @return array{status: int, type: string, body: string}|null
 */
function panplayRelayCached(string $key, int $ttl, callable $producer): ?array
{
    $file = panplayTcCacheDir('relay') . '/' . hash('sha256', $key) . '.json';
    if (is_file($file) && (time() - (int) filemtime($file)) < $ttl) {
        $cached = json_decode((string) @file_get_contents($file), true);
        if (is_array($cached) && isset($cached['status'], $cached['type'], $cached['body'])) {
            return $cached;
        }
    }
    $fresh = $producer();
    if ($fresh !== null) {
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporary, json_encode($fresh, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) !== false) {
            @rename($temporary, $file);
        }
    }
    return $fresh;
}

function panplayRelayRespond(array $payload, string $default, int $browserSeconds): never
{
    http_response_code($payload['status']);
    header('Content-Type: ' . ($payload['type'] !== '' ? $payload['type'] : $default));
    header('Cache-Control: private, max-age=' . $browserSeconds);
    header('X-Content-Type-Options: nosniff');
    echo $payload['body'];
    exit;
}

function panplayRelayStation(): string
{
    $station = strtolower(trim((string) ($_GET['station'] ?? '')));
    if (preg_match('/^[a-z0-9_-]{1,80}$/D', $station) !== 1) {
        panplayRelayFail('invalid-station', 400);
    }
    return $station;
}

function panplayRelayLaut(): never
{
    $station = panplayRelayStation();
    $path = (string) ($_GET['path'] ?? '');
    if (!array_key_exists($path, PANPLAY_RELAY_LAUT_PATHS)) {
        panplayRelayFail('invalid-path', 400);
    }
    $ttl = PANPLAY_RELAY_LAUT_PATHS[$path];
    $url = 'https://api.laut.fm/station/' . rawurlencode($station) . $path;

    $failure = null;
    $payload = panplayRelayCached('laut|' . $url, $ttl, static function () use ($url, &$failure): ?array {
        $result = panplayTcFetch($url, 'application/json', PANPLAY_RELAY_JSON_MAX_BYTES, 10, 0);
        if (!$result['ok'] || json_decode($result['body'], true) === null) {
            $failure = $result['ok'] ? ['error' => 'invalid-json', 'status' => 502] + $result : $result;
            return null;
        }
        return ['status' => 200, 'type' => 'application/json; charset=utf-8', 'body' => $result['body']];
    });
    if ($payload === null) {
        panplayRelayFetchFailure($failure ?? ['error' => 'upstream-error', 'status' => 502]);
    }
    panplayRelayRespond($payload, 'application/json; charset=utf-8', min(5, $ttl));
}

function panplayRelayLautSearch(): never
{
    $query = trim((string) ($_GET['q'] ?? ''));
    $length = function_exists('mb_strlen') ? mb_strlen($query, 'UTF-8') : strlen($query);
    if ($length < 2 || $length > 60 || preg_match('/[\x00-\x1F\x7F]/', $query) === 1) {
        panplayRelayFail('invalid-query', 400);
    }
    $url = 'https://api.laut.fm/search/stations?limit=24&query=' . rawurlencode($query);

    $failure = null;
    $payload = panplayRelayCached('lautsearch|' . mb_strtolower($query, 'UTF-8'), 120, static function () use ($url, &$failure): ?array {
        $result = panplayTcFetch($url, 'application/json', PANPLAY_RELAY_JSON_MAX_BYTES, 10, 0);
        if (!$result['ok'] || json_decode($result['body'], true) === null) {
            $failure = $result['ok'] ? ['error' => 'invalid-json', 'status' => 502] + $result : $result;
            return null;
        }
        return ['status' => 200, 'type' => 'application/json; charset=utf-8', 'body' => $result['body']];
    });
    if ($payload === null) {
        panplayRelayFetchFailure($failure ?? ['error' => 'upstream-error', 'status' => 502]);
    }
    panplayRelayRespond($payload, 'application/json; charset=utf-8', 30);
}

function panplayRelayRich(): never
{
    $site = trim((string) ($_GET['site'] ?? ''));
    $parts = parse_url($site);
    $host = strtolower((string) ($parts['host'] ?? ''));
    if (!is_array($parts) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true) || $host === '') {
        panplayRelayFail('invalid-site', 400);
    }
    $url = 'https://' . $host . '/playercontent.md';

    $failure = null;
    $payload = panplayRelayCached('rich|' . $url, 300, static function () use ($url, &$failure): ?array {
        $result = panplayTcFetch($url, 'text/markdown, text/plain;q=0.9', PANPLAY_RELAY_RICH_MAX_BYTES, 8, 2);
        if ($result['status'] === 404 || ($result['ok'] && !str_starts_with($result['type'], 'text/'))) {
            return ['status' => 404, 'type' => 'text/plain; charset=utf-8', 'body' => ''];
        }
        if (!$result['ok']) {
            $failure = $result;
            return null;
        }
        return ['status' => 200, 'type' => 'text/markdown; charset=utf-8', 'body' => $result['body']];
    });
    if ($payload === null) {
        panplayRelayFetchFailure($failure ?? ['error' => 'upstream-error', 'status' => 502]);
    }
    if ($payload['status'] !== 200) {
        panplayRelayFail('not-found', 404);
    }
    panplayRelayRespond($payload, 'text/markdown; charset=utf-8', 60);
}

/** Hosts a laut.fm stream may redirect to: laut.fm itself and its stream subdomains, https only. */
function panplayRelayIsLautHost(string $url): bool
{
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    return strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
        && ($host === 'laut.fm' || str_ends_with($host, '.laut.fm'));
}

function panplayRelayStream(): never
{
    $station = panplayRelayStation();
    $url = 'https://stream.laut.fm/' . rawurlencode($station);

    for ($hop = 0; $hop <= PANPLAY_RELAY_STREAM_MAX_REDIRECTS; $hop++) {
        if (!panplayRelayIsLautHost($url) || panplayTcPublicTarget($url) === null) {
            panplayRelayFail('target-rejected', 502);
        }
        $options = panplayTcCurlOptions('GET', $url, ['Accept: audio/*', 'Icy-MetaData: 0']);
        if ($options === null) {
            panplayRelayFail('policy-blocked', 451);
        }

        $status = 0;
        $location = '';
        $contentType = '';
        $started = false;
        $handle = curl_init($url);
        curl_setopt_array($handle, $options + [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_BUFFERSIZE => 16384,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$status, &$location, &$contentType): int {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $match) === 1) {
                    $status = (int) $match[1];
                } elseif (stripos($line, 'location:') === 0) {
                    $location = trim(substr($line, 9));
                } elseif (stripos($line, 'content-type:') === 0) {
                    $contentType = trim(substr($line, 13));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$status, &$contentType, &$started): int {
                if ($status !== 200) {
                    return strlen($chunk); // redirect or error body: discard
                }
                if (!$started) {
                    $started = true;
                    @set_time_limit(0);
                    ini_set('zlib.output_compression', '0');
                    while (ob_get_level() > 0) {
                        ob_end_clean();
                    }
                    http_response_code(200);
                    header('Content-Type: ' . (preg_match('#^audio/[A-Za-z0-9.+\-]+#', $contentType) === 1 ? $contentType : 'audio/mpeg'));
                    header('Cache-Control: no-store');
                    header('Accept-Ranges: none');
                    header('X-Accel-Buffering: no');
                    header('X-Content-Type-Options: nosniff');
                }
                if (connection_aborted()) {
                    return 0;
                }
                echo $chunk;
                flush();
                return strlen($chunk);
            },
        ]);
        curl_exec($handle);
        curl_close($handle);

        if ($started) {
            exit;
        }
        if ($status >= 300 && $status < 400 && $location !== '') {
            $url = $location;
            continue;
        }
        panplayRelayFail('upstream-' . $status, 502);
    }
    panplayRelayFail('too-many-redirects', 502);
}

// --- Dispatch -------------------------------------------------------------

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
    header('Allow: GET');
    panplayRelayFail('get-required', 405);
}
// Same-origin use only: a browser tells us when a page of another site asks.
if (strtolower((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin')) === 'cross-site') {
    panplayRelayFail('cross-site-denied', 403);
}

$service = (string) ($_GET['svc'] ?? '');
if ($service === 'status') {
    panplayRelayJson(['ok' => true, 'bot' => panplayTcHasIdentity()]);
}
if (!panplayTcHasIdentity()) {
    panplayRelayFail('bot-unavailable', 503);
}

match ($service) {
    'laut' => panplayRelayLaut(),
    'lautsearch' => panplayRelayLautSearch(),
    'rich' => panplayRelayRich(),
    'stream' => panplayRelayStream(),
    default => panplayRelayFail('unknown-service', 400),
};
