<?php
declare(strict_types=1);

/**
 * PanPlay Retriever ("the bot") — client side of the Pangom TrustCenter.
 *
 * The TrustCenter (https://tc.pangom.net/) is a publisher and registry, not a
 * proxy. A registered PanPlay installation ("instance") holds its own Ed25519
 * key and does three things with it, all implemented here:
 *
 *  1. Signs its own server-side outbound requests with the fixed RFC 9421
 *     profile "tc-platform-v2" (covered: @method, @target-uri,
 *     client-policy-digest, request-id), so a third party can ask the
 *     TrustCenter who is calling.
 *  2. Fetches the public central retrieval policy (global emergency stop plus
 *     host/path blocks) and obeys it locally.
 *  3. Can check in (signed GET) to prove its key is deployed.
 *
 * The private key never ships with PanPlay. It stays in a file outside the web
 * root, configured through $cfg_tc_key_file (data/storage.php) or the untracked
 * data/tc-identity.local.php. Without an identity there is no bot: callers fall
 * back to their previous direct behaviour and nothing here signs anything.
 *
 * Everything is fail-safe: a TrustCenter outage never blocks playback (the last
 * cached policy, or "allowed" if there is none), but an explicit policy block
 * always wins.
 */

const PANPLAY_TC_DEFAULT_BASE = 'https://tc.pangom.net/';
const PANPLAY_TC_SIGNATURE_TAG = 'tc-platform-v2';
const PANPLAY_TC_COMPONENTS = ['@method', '@target-uri', 'client-policy-digest', 'request-id'];
const PANPLAY_TC_POLICY_TTL = 300;
const PANPLAY_TC_POLICY_MAX_BYTES = 262144;
const PANPLAY_TC_PRODUCT = 'panplay';

/**
 * Variables of data/storage.php, read in an isolated scope so that stand-alone
 * endpoints (relay, image proxy) work without having loaded the runtime first.
 *
 * @return array<string, mixed>
 */
function panplayTcStorage(): array
{
    static $variables = null;
    if ($variables === null) {
        $file = dirname(__DIR__, 2) . '/data/storage.php';
        $variables = is_file($file) ? (static function (string $storageFile): array {
            include $storageFile;
            return get_defined_vars();
        })($file) : [];
    }
    return $variables;
}

/**
 * Effective bot configuration.
 *
 * @return array{enabled: bool, base_url: string, product: string, instance_id: string, key_file: string}
 */
function panplayTcConfig(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $storage = panplayTcStorage();
    $config = [
        'enabled' => (bool) ($storage['cfg_tc_enabled'] ?? true),
        'base_url' => (string) ($storage['cfg_tc_base_url'] ?? PANPLAY_TC_DEFAULT_BASE),
        'product' => PANPLAY_TC_PRODUCT,
        'instance_id' => (string) ($storage['cfg_tc_instance_id'] ?? ''),
        'key_file' => (string) ($storage['cfg_tc_key_file'] ?? ''),
    ];

    // Untracked per-installation override (never committed, never part of a release).
    $local = dirname(__DIR__, 2) . '/data/tc-identity.local.php';
    if (is_file($local)) {
        $override = (static function (string $file) {
            return require $file;
        })($local);
        if (is_array($override)) {
            foreach (['base_url', 'instance_id', 'key_file'] as $key) {
                if (isset($override[$key]) && is_string($override[$key])) {
                    $config[$key] = $override[$key];
                }
            }
            if (isset($override['enabled'])) {
                $config['enabled'] = (bool) $override['enabled'];
            }
        }
    }

    $base = rtrim($config['base_url'], '/') . '/';
    $config['base_url'] = str_starts_with($base, 'https://') ? $base : PANPLAY_TC_DEFAULT_BASE;
    if (preg_match('/^[A-Za-z0-9._\-]{1,80}$/D', $config['instance_id']) !== 1) {
        $config['instance_id'] = '';
    }
    return $config;
}

/** Directory for cached policy and relay responses; created on demand. */
function panplayTcCacheDir(string $sub = ''): string
{
    $dir = dirname(__DIR__, 2) . '/data/tc-cache' . ($sub !== '' ? '/' . $sub : '');
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function panplayTcBase64UrlDecode(string $value): string|false
{
    $padding = strlen($value) % 4;
    if ($padding !== 0) {
        $value .= str_repeat('=', 4 - $padding);
    }
    return base64_decode(strtr($value, '-_', '+/'), true);
}

/** Load the instance's Ed25519 secret key from its JWK file, or null. The key is never logged or returned to callers outside this file. */
function panplayTcLoadSecretKey(): ?string
{
    $config = panplayTcConfig();
    if ($config['key_file'] === '' || !function_exists('sodium_crypto_sign_detached')) {
        return null;
    }
    $payload = json_decode((string) @file_get_contents($config['key_file']), true);
    if (!is_array($payload) || !is_string($payload['d'] ?? null)) {
        return null;
    }
    $secret = panplayTcBase64UrlDecode($payload['d']);
    if (is_string($secret) && strlen($secret) === SODIUM_CRYPTO_SIGN_SEEDBYTES) {
        $secret = sodium_crypto_sign_secretkey(sodium_crypto_sign_seed_keypair($secret));
    }
    return is_string($secret) && strlen($secret) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES ? $secret : null;
}

/** True if this installation has a usable bot identity (enabled, instance ID, readable key, libsodium). */
function panplayTcHasIdentity(): bool
{
    static $has = null;
    if ($has === null) {
        $config = panplayTcConfig();
        $secret = $config['enabled'] && $config['instance_id'] !== '' ? panplayTcLoadSecretKey() : null;
        $has = $secret !== null;
        if ($secret !== null) {
            sodium_memzero($secret);
        }
    }
    return $has;
}

/** Same canonical JSON and digest as the TrustCenter publishes, so a received policy can be verified. */
function panplayTcPolicyDigest(array $policy): string
{
    $entries = [];
    foreach ((array) ($policy['entries'] ?? []) as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $entries[] = [
            'host' => strtolower(rtrim((string) ($entry['host'] ?? ''), '.')),
            'include_subdomains' => !empty($entry['include_subdomains']),
            'path_prefix' => (string) ($entry['path_prefix'] ?? '/'),
            'reason' => (string) ($entry['reason'] ?? ''),
            'added_at' => $entry['added_at'] ?? null,
            'expires_at' => $entry['expires_at'] ?? null,
        ];
    }
    usort($entries, static fn(array $a, array $b): int => strcmp(
        $a['host'] . "\0" . $a['path_prefix'] . "\0" . json_encode($a),
        $b['host'] . "\0" . $b['path_prefix'] . "\0" . json_encode($b)
    ));
    return 'sha256=' . hash('sha256', (string) json_encode([
        'schema_version' => (int) ($policy['schema_version'] ?? 1),
        'policy_version' => (int) ($policy['policy_version'] ?? 1),
        'product_token' => (string) ($policy['product_token'] ?? ''),
        'retrieval_enabled' => (bool) ($policy['retrieval_enabled'] ?? true),
        'issued_at' => (string) ($policy['issued_at'] ?? ''),
        'message' => (string) ($policy['message'] ?? ''),
        'entries' => $entries,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

/** Plain, unsigned, size-limited GET of a TrustCenter document (policy, check-in helpers). */
function panplayTcSimpleGet(string $url, array $headers = [], int $maxBytes = PANPLAY_TC_POLICY_MAX_BYTES): ?array
{
    if (!function_exists('curl_init')) {
        return null;
    }
    $body = '';
    $tooLarge = false;
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_USERAGENT => panplayTcUserAgent(null, false),
        CURLOPT_HTTPHEADER => array_merge(['Accept: application/json'], $headers),
        CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body, &$tooLarge, $maxBytes): int {
            if (strlen($body) + strlen($chunk) > $maxBytes) {
                $tooLarge = true;
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $ok = curl_exec($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);
    if ($ok === false || $tooLarge) {
        return null;
    }
    return ['status' => $status, 'body' => $body];
}

/**
 * The central retrieval policy for this instance (or the product if there is no
 * identity), cached for PANPLAY_TC_POLICY_TTL seconds; a stale cache is used
 * when the TrustCenter is unreachable. Returns null if no valid policy exists.
 */
function panplayTcPolicy(): ?array
{
    static $memo = false;
    if ($memo !== false) {
        return $memo;
    }
    $config = panplayTcConfig();
    if (!$config['enabled']) {
        return $memo = null;
    }

    $scope = $config['instance_id'] !== '' ? 'instance=' . rawurlencode($config['instance_id']) : 'product=' . $config['product'];
    $cacheFile = panplayTcCacheDir() . '/policy-' . sha1($config['base_url'] . $scope) . '.json';
    $cached = is_file($cacheFile) ? json_decode((string) @file_get_contents($cacheFile), true) : null;
    $fresh = is_array($cached) && is_array($cached['policy'] ?? null) && (time() - (int) ($cached['fetched_at'] ?? 0)) < PANPLAY_TC_POLICY_TTL;
    if ($fresh) {
        return $memo = $cached['policy'];
    }

    $response = panplayTcSimpleGet($config['base_url'] . '?policy=1&' . $scope);
    if ($response !== null && $response['status'] === 200) {
        $policy = json_decode($response['body'], true);
        // Accept only a well-formed policy whose digest matches its own content.
        if (is_array($policy) && ($policy['schema_version'] ?? null) === 1
            && is_string($policy['policy_digest'] ?? null)
            && hash_equals(panplayTcPolicyDigest($policy), $policy['policy_digest'])) {
            @file_put_contents($cacheFile, json_encode(['fetched_at' => time(), 'policy' => $policy], JSON_UNESCAPED_SLASHES), LOCK_EX);
            return $memo = $policy;
        }
    }
    if (is_array($cached) && is_array($cached['policy'] ?? null)) {
        return $memo = $cached['policy']; // stale beats nothing
    }
    return $memo = null;
}

/**
 * May this URL be retrieved under the central policy?
 *
 * @return array{allowed: bool, reason: string}
 */
function panplayTcUrlAllowed(string $url): array
{
    $policy = panplayTcPolicy();
    if ($policy === null) {
        return ['allowed' => true, 'reason' => 'no-policy'];
    }
    if (empty($policy['retrieval_enabled'])) {
        return ['allowed' => false, 'reason' => 'retrieval-disabled'];
    }
    $host = strtolower(rtrim((string) parse_url($url, PHP_URL_HOST), '.'));
    $path = (string) (parse_url($url, PHP_URL_PATH) ?? '/');
    $path = $path === '' ? '/' : $path;
    foreach ((array) ($policy['entries'] ?? []) as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $expires = $entry['expires_at'] ?? null;
        if ($expires !== null && (strtotime((string) $expires) ?: 0) <= time()) {
            continue;
        }
        $entryHost = strtolower(rtrim((string) ($entry['host'] ?? ''), '.'));
        if ($entryHost === '') {
            continue;
        }
        $hostMatches = $host === $entryHost || (!empty($entry['include_subdomains']) && str_ends_with($host, '.' . $entryHost));
        $prefix = (string) ($entry['path_prefix'] ?? '/');
        if ($hostMatches && str_starts_with($path, $prefix)) {
            return ['allowed' => false, 'reason' => 'host-blocked'];
        }
    }
    return ['allowed' => true, 'reason' => 'allowed'];
}

/** User-Agent in the form the policy prescribes: product token plus an information URL. */
function panplayTcUserAgent(?string $signedAs, bool $usePolicy = true): string
{
    $token = 'PanPlay-Retriever';
    $policy = $usePolicy ? panplayTcPolicy() : null;
    if (is_array($policy) && is_string($policy['product_token'] ?? null) && preg_match('/^[A-Za-z0-9._\-]{1,64}$/D', $policy['product_token']) === 1) {
        $token = $policy['product_token'];
    }
    return $token . '/0.3 (+https://tc.pangom.net/' . ($signedAs !== null ? '; instance=' . $signedAs : '') . ')';
}

/**
 * Headers that sign a request with the instance key, or null without identity.
 *
 * @return array<string, string>|null
 */
function panplayTcSignedHeaders(string $method, string $url): ?array
{
    if (!panplayTcHasIdentity()) {
        return null;
    }
    $config = panplayTcConfig();
    $secret = panplayTcLoadSecretKey();
    if ($secret === null) {
        return null;
    }
    $policy = panplayTcPolicy();
    $digest = is_array($policy) && is_string($policy['policy_digest'] ?? null) ? $policy['policy_digest'] : 'unavailable';
    $requestId = bin2hex(random_bytes(12));
    $created = time();
    $nonce = bin2hex(random_bytes(16));
    $method = strtoupper($method);

    $params = '(' . implode(' ', array_map(static fn(string $c): string => '"' . $c . '"', PANPLAY_TC_COMPONENTS)) . ')'
        . ';created=' . $created
        . ';keyid="' . $config['instance_id'] . '"'
        . ';alg="ed25519"'
        . ';nonce="' . $nonce . '"'
        . ';tag="' . PANPLAY_TC_SIGNATURE_TAG . '"';
    $values = ['@method' => $method, '@target-uri' => $url, 'client-policy-digest' => $digest, 'request-id' => $requestId];
    $lines = [];
    foreach (PANPLAY_TC_COMPONENTS as $component) {
        $lines[] = '"' . $component . '": ' . $values[$component];
    }
    $lines[] = '"@signature-params": ' . $params;

    $signature = sodium_crypto_sign_detached(implode("\n", $lines), $secret);
    sodium_memzero($secret);

    return [
        'Signature-Input' => 'sig1=' . $params,
        'Signature' => 'sig1=:' . base64_encode($signature) . ':',
        'Client-Policy-Digest' => $digest,
        'Request-ID' => $requestId,
    ];
}

/**
 * cURL options that make one request bot-conformant: policy check, product
 * User-Agent and — with an identity — the signature headers.
 *
 * Call it per request (and per redirect hop); the signature covers method and URL.
 * Returns null if the central policy forbids retrieving this URL.
 *
 * @param list<string> $headers further header lines, e.g. 'Accept: ...'
 * @return array<int, mixed>|null
 */
function panplayTcCurlOptions(string $method, string $url, array $headers = []): ?array
{
    if (!panplayTcConfig()['enabled']) {
        return [CURLOPT_USERAGENT => 'PanPlay-Retriever/0.3', CURLOPT_HTTPHEADER => $headers];
    }
    if (!panplayTcUrlAllowed($url)['allowed']) {
        return null;
    }
    $signed = panplayTcSignedHeaders($method, $url);
    $lines = $headers;
    if ($signed !== null) {
        foreach ($signed as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }
    }
    return [
        CURLOPT_USERAGENT => panplayTcUserAgent($signed !== null ? panplayTcConfig()['instance_id'] : null),
        CURLOPT_HTTPHEADER => $lines,
    ];
}

/**
 * Resolve a URL to a public address and pin it (SSRF protection for URLs that
 * come from users or third-party data). https only, default port only unless
 * $allowHttp; private and reserved ranges are rejected.
 *
 * @return array{url: string, host: string, port: int, ip: string}|null
 */
function panplayTcPublicTarget(string $url, bool $allowHttp = false): ?array
{
    $parts = parse_url($url);
    if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
        return null;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    if ($scheme !== 'https' && !($allowHttp && $scheme === 'http')) {
        return null;
    }
    $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
    if ($host === '' || preg_match('/^[a-z0-9.\-]+$/D', $host) !== 1) {
        return null;
    }
    $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
    if ($port !== 443 && $port !== 80) {
        return null;
    }
    $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
    foreach ($addresses as $address) {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return ['url' => $url, 'host' => $host, 'port' => $port, 'ip' => $address];
        }
    }
    return null;
}

/**
 * Bot-conformant GET returning a bounded body (for the relay's JSON and text
 * services). Redirects are followed only within the same host and re-checked.
 *
 * @return array{ok: bool, status: int, body: string, type: string, via: string, error: string}
 */
function panplayTcFetch(string $url, string $accept, int $maxBytes = 524288, int $timeout = 10, int $maxRedirects = 2): array
{
    $result = ['ok' => false, 'status' => 0, 'body' => '', 'type' => '', 'via' => 'none', 'error' => ''];
    if (!function_exists('curl_init')) {
        $result['error'] = 'curl-unavailable';
        return $result;
    }
    // Redirects may stay on the same site, including the www/apex pair (laut.de <-> www.laut.de).
    $siteKey = static fn(string $host): string => preg_replace('/^www\./', '', strtolower($host)) ?? '';
    $originHost = strtolower((string) parse_url($url, PHP_URL_HOST));

    for ($hop = 0; $hop <= $maxRedirects; $hop++) {
        $target = panplayTcPublicTarget($url);
        if ($target === null || $siteKey($target['host']) !== $siteKey($originHost)) {
            $result['error'] = 'target-rejected';
            return $result;
        }
        $options = panplayTcCurlOptions('GET', $url, ['Accept: ' . $accept]);
        if ($options === null) {
            $result['error'] = 'policy-blocked';
            $result['via'] = 'blocked';
            return $result;
        }
        $result['via'] = panplayTcHasIdentity() && panplayTcConfig()['enabled'] ? 'bot' : 'unsigned';

        $body = '';
        $tooLarge = false;
        $location = '';
        $handle = curl_init($url);
        curl_setopt_array($handle, $options + [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_RESOLVE => [$target['host'] . ':443:' . $target['ip']],
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$location): int {
                if (stripos($line, 'location:') === 0) {
                    $location = trim(substr($line, 9));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body, &$tooLarge, $maxBytes): int {
                if (strlen($body) + strlen($chunk) > $maxBytes) {
                    $tooLarge = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $type = strtolower(trim(explode(';', (string) curl_getinfo($handle, CURLINFO_CONTENT_TYPE), 2)[0]));
        curl_close($handle);

        if ($status >= 300 && $status < 400 && $location !== '') {
            $currentHost = (string) parse_url($url, PHP_URL_HOST);
            $next = (string) (parse_url($location, PHP_URL_SCHEME) === null
                ? 'https://' . $currentHost . '/' . ltrim($location, '/')
                : $location);
            $url = $next;
            continue;
        }
        if ($ok === false || $tooLarge) {
            $result['status'] = $status;
            $result['error'] = $tooLarge ? 'too-large' : 'transfer-failed';
            return $result;
        }
        return ['ok' => $status >= 200 && $status < 300, 'status' => $status, 'body' => $body, 'type' => $type, 'via' => $result['via'], 'error' => ''];
    }
    $result['error'] = 'too-many-redirects';
    return $result;
}

/**
 * Signed check-in to the TrustCenter: proves the instance key is deployed.
 *
 * @return array{ok: bool, status: int, detail: string}
 */
function panplayTcCheckin(): array
{
    $config = panplayTcConfig();
    if (!panplayTcHasIdentity()) {
        return ['ok' => false, 'status' => 0, 'detail' => 'no-identity'];
    }
    $url = $config['base_url'] . '?checkin=1';
    $headers = panplayTcSignedHeaders('GET', $url);
    if ($headers === null) {
        return ['ok' => false, 'status' => 0, 'detail' => 'signing-failed'];
    }
    $lines = [];
    foreach ($headers as $name => $value) {
        $lines[] = $name . ': ' . $value;
    }
    $response = panplayTcSimpleGet($url, $lines, 8192);
    if ($response === null) {
        return ['ok' => false, 'status' => 0, 'detail' => 'unreachable'];
    }
    $body = json_decode($response['body'], true);
    return [
        'ok' => $response['status'] === 200 && is_array($body) && !empty($body['ok']),
        'status' => $response['status'],
        'detail' => is_array($body) ? (string) ($body['reason'] ?? ($body['status'] ?? '')) : '',
    ];
}
