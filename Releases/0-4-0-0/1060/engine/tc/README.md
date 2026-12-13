# engine/tc — PanPlay's TrustCenter client ("the bot")

PanPlay's server-side external requests can identify themselves to the Pangom
TrustCenter (https://tc.pangom.net/). The TrustCenter is a registry and policy
publisher, not a proxy. A registered installation ("instance") holds its own
Ed25519 key.

| File | Purpose |
| --- | --- |
| `retriever.php` | Config, central policy (cached, digest-verified), RFC 9421 signing (`tc-platform-v2`), cURL helper `panplayTcCurlOptions()`, bounded fetch `panplayTcFetch()`, SSRF-safe `panplayTcPublicTarget()`, check-in |
| `tc-status.php` | CLI diagnostics: `php engine/tc/tc-status.php [--checkin]` (404 on the web, never prints key material) |
| `../relay.php` | Same-origin relay for laut.fm station data, station Rich Content and (opt-in) the laut.fm live stream |

## Configuration (`data/storage.php`)

| Variable | Meaning |
| --- | --- |
| `$cfg_tc_enabled` | Master switch. `false` disables policy check, signing and relay. |
| `$cfg_tc_instance_id` | Instance ID registered at the TrustCenter. Empty = no bot. |
| `$cfg_tc_key_file` | Absolute path to the private key file (JWK JSON, member `d`). **Outside the web root, never committed.** |
| `$cfg_tc_base_url` | TrustCenter address, https only. |

A development checkout may instead use the untracked `data/tc-identity.local.php`
(`return ['instance_id' => ..., 'key_file' => ...];`). It is git-ignored and must
never be copied into a frozen release; neither must `data/tc-cache/`.

## Behaviour

- **No identity:** nothing is signed, the browser calls laut.fm and station sites
  directly (previous behaviour). The relay answers `503 bot-unavailable`.
- **Identity:** server-side requests (CPM filter list, Baseaudio file analysis,
  laut.fm image proxy) are policy-checked, carry the product `User-Agent` and the
  signature headers. laut.fm station data and Rich Content go through the relay
  with a short server cache. If the relay cannot answer, the browser falls back to
  direct requests — except on `451`, the central policy block, which is final.
- **Audio** is never relayed by default. Webstream (Baseaudio) audio always plays
  directly. The laut.fm live stream plays directly unless the visitor sets
  `lfmstreambot=y` (laut.fm module setting, shown only with an identity); that
  relays through PHP, signed, one process per listener.
- **TrustCenter outage:** the last cached policy is used; with none, requests stay
  allowed. An explicit policy block always wins.
