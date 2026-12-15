<?php
declare(strict_types=1);

/**
 * Command-line diagnostics for the TrustCenter client ("the bot").
 *
 *   php engine/tc/tc-status.php            show identity, policy and bot readiness
 *   php engine/tc/tc-status.php --checkin  additionally send a signed check-in
 *
 * Never reachable through the web server, never prints key material.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__, 2) . '/data/storage.php';
require_once __DIR__ . '/retriever.php';

$config = panplayTcConfig();
$line = static function (string $label, string $value): void {
    echo str_pad($label, 26) . $value . PHP_EOL;
};

$line('TrustCenter', $config['base_url']);
$line('Client enabled', $config['enabled'] ? 'yes' : 'no');
$line('Instance ID', $config['instance_id'] !== '' ? $config['instance_id'] : '(none configured)');
$line('Key file configured', $config['key_file'] !== '' ? 'yes' : 'no');
$line('libsodium', function_exists('sodium_crypto_sign_detached') ? 'yes' : 'NO');
$line('Identity usable', panplayTcHasIdentity() ? 'yes — the bot is available' : 'no — direct requests, nothing is signed');

$policy = panplayTcPolicy();
if ($policy === null) {
    $line('Central policy', 'not available (requests stay allowed)');
} else {
    $line('Policy product token', (string) ($policy['product_token'] ?? ''));
    $line('Policy version', (string) ($policy['policy_version'] ?? ''));
    $line('Policy digest', (string) ($policy['policy_digest'] ?? ''));
    $line('Retrieval enabled', !empty($policy['retrieval_enabled']) ? 'yes' : 'NO (emergency stop)');
    $line('Blocked host entries', (string) count((array) ($policy['entries'] ?? [])));
}

foreach (['https://api.laut.fm/station/eins', 'https://stream.laut.fm/eins'] as $probe) {
    $verdict = panplayTcUrlAllowed($probe);
    $line('Policy for ' . parse_url($probe, PHP_URL_HOST), $verdict['allowed'] ? 'allowed' : 'BLOCKED (' . $verdict['reason'] . ')');
}

if (in_array('--checkin', $argv, true)) {
    $result = panplayTcCheckin();
    $line('Check-in', ($result['ok'] ? 'OK' : 'FAILED') . ' (HTTP ' . $result['status'] . ($result['detail'] !== '' ? ', ' . $result['detail'] : '') . ')');
}
