<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/tc/retriever.php';

/**
 * Does this laut.fm station exist?
 *
 * true  = the API knows it; false = the API answered 404 (definitive);
 * null  = unknown (timeout, outage, policy block, rate limit) — the caller must
 *         carry on as if the station exists, so a hiccup never blocks the player.
 *
 * The lookup uses the TrustCenter client (signed when this instance has an
 * identity, policy-checked either way) and is cached briefly per station.
 */
function panplayLautStationExists(string $station): ?bool
{
    if (preg_match('/^[a-z0-9_-]{1,80}$/D', $station) !== 1) {
        return false;
    }
    $file = panplayTcCacheDir('station') . '/' . hash('sha256', $station) . '.json';
    if (is_file($file)) {
        $cached = json_decode((string) @file_get_contents($file), true);
        if (is_array($cached) && isset($cached['exists']) && is_bool($cached['exists'])) {
            $ttl = $cached['exists'] ? 600 : 120;
            if ((time() - (int) filemtime($file)) < $ttl) {
                return $cached['exists'];
            }
        }
    }

    $result = panplayTcFetch('https://api.laut.fm/station/' . rawurlencode($station), 'application/json', 262144, 4, 0);
    $exists = null;
    if ($result['status'] === 404) {
        $exists = false;
    } elseif ($result['ok'] && is_array(json_decode($result['body'], true))) {
        $exists = true;
    }
    if ($exists !== null) {
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporary, json_encode(['exists' => $exists])) !== false) {
            @rename($temporary, $file);
        }
    }
    return $exists;
}
