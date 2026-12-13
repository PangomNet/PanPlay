<?php
declare(strict_types=1);

/**
 * PanPlay theme catalog on top of the bundled Pangom Web Framework.
 *
 * The list of selectable themes is read from the theme manifests that ship with
 * the bundled PWF (rscs/pwf/themes/*.theme.json), so replacing rscs/pwf with a
 * newer PWF distribution is enough to offer its themes. Only what the manifests
 * cannot know lives here: the heritage ordering of the eleven player themes,
 * their original color scheme, and the retired pre-alpha.7 theme IDs.
 */

/** Player themes in presentation order, with the color scheme of the original design. */
const PANPLAY_PLAYER_THEMES = [
    'the-player' => 'dark',
    'lite' => 'light',
    'loud' => 'dark',
    'high-contrast' => 'dark',
    'glass' => 'dark',
    'deepin' => 'dark',
    'aqua' => 'light',
    'aero' => 'light',
    'experience' => 'light',
    'chunky-90s' => 'light',
    'metro' => 'dark',
];

/** Default theme if nothing valid is requested. */
const PANPLAY_DEFAULT_THEME = 'the-player';

/**
 * Old theme IDs (PWF alpha.6 era and the short aliases of the first PWF builds)
 * mapped to their current IDs, so existing links with ?theme=... keep working.
 */
const PANPLAY_THEME_ALIASES = [
    'panplay-default' => 'the-player', 'panplay-light' => 'lite', 'panplay-laut' => 'loud',
    'panplay-hc-dark' => 'high-contrast', 'panplay-glass' => 'glass', 'panplay-deepin' => 'deepin',
    'panplay-aqua' => 'aqua', 'panplay-aero' => 'aero', 'panplay-winxp' => 'experience',
    'panplay-win9x' => 'chunky-90s', 'panplay-cosmo' => 'metro', 'artwork-ostfriesland' => 'artwork',
    'default' => 'the-player', 'light' => 'lite', 'laut' => 'loud', 'hcdark' => 'high-contrast',
    'winxp' => 'experience', 'win9x' => 'chunky-90s', 'cosmo' => 'metro',
];

/**
 * Read the theme manifests and return the catalog, keyed by theme ID.
 *
 * Each entry: name (string), scheme ('light'|'dark', the scheme to start in),
 * variants (list of ['id' => string, 'name' => string, 'names' => array]).
 * Always contains at least the default theme, even if no manifest is readable.
 *
 * @return array<string, array{name: string, scheme: string, variants: list<array{id: string, name: string, names: array<string, string>}>}>
 */
function panplayThemeCatalog(string $themeDir): array
{
    $found = [];
    foreach (glob(rtrim($themeDir, '/\\') . '/*.theme.json') ?: [] as $file) {
        $manifest = json_decode((string) @file_get_contents($file), true);
        if (!is_array($manifest)) {
            continue;
        }
        $id = $manifest['id'] ?? null;
        $name = $manifest['name'] ?? null;
        if (!is_string($id) || !preg_match('/^[a-z0-9-]{1,40}$/', $id) || !is_string($name) || $name === '') {
            continue;
        }
        if (!is_file(rtrim($themeDir, '/\\') . '/' . $id . '.css')) {
            continue;
        }
        $variants = [];
        foreach (is_array($manifest['variants'] ?? null) ? $manifest['variants'] : [] as $variant) {
            if (!is_array($variant) || !is_string($variant['id'] ?? null)
                || !preg_match('/^[a-z0-9-]{1,40}$/', $variant['id']) || !is_string($variant['name'] ?? null)) {
                continue;
            }
            $names = [];
            foreach (is_array($variant['names'] ?? null) ? $variant['names'] : [] as $code => $label) {
                if (is_string($code) && is_string($label)) {
                    $names[strtolower($code)] = $label;
                }
            }
            $variants[] = ['id' => $variant['id'], 'name' => $variant['name'], 'names' => $names];
        }
        $found[$id] = [
            'name' => $name,
            'scheme' => PANPLAY_PLAYER_THEMES[$id] ?? 'dark',
            'variants' => $variants,
        ];
    }

    $catalog = [];
    foreach (array_keys(PANPLAY_PLAYER_THEMES) as $id) {
        if (isset($found[$id])) {
            $catalog[$id] = $found[$id];
            unset($found[$id]);
        }
    }
    uasort($found, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));
    $catalog += $found;

    if ($catalog === []) {
        $catalog[PANPLAY_DEFAULT_THEME] = ['name' => 'The Player', 'scheme' => 'dark', 'variants' => []];
    }
    return $catalog;
}

/** Resolve a requested theme ID (current ID, old ID, or alias) to a catalog ID. */
function panplayResolveTheme(array $catalog, string $requested): string
{
    $requested = strtolower(trim($requested));
    if (isset($catalog[$requested])) {
        return $requested;
    }
    $aliased = PANPLAY_THEME_ALIASES[$requested] ?? null;
    if ($aliased !== null && isset($catalog[$aliased])) {
        return $aliased;
    }
    return isset($catalog[PANPLAY_DEFAULT_THEME]) ? PANPLAY_DEFAULT_THEME : (string) array_key_first($catalog);
}

/** Variant ID to use for a theme: the requested one if the theme has it, else its first, else ''. */
function panplayResolveVariant(array $catalog, string $theme, string $requested): string
{
    $variants = $catalog[$theme]['variants'] ?? [];
    if ($variants === []) {
        return '';
    }
    $requested = strtolower(trim($requested));
    foreach ($variants as $variant) {
        if ($variant['id'] === $requested) {
            return $requested;
        }
    }
    return $variants[0]['id'];
}

/** Display name of a variant in the given language (base code, e.g. "de"), falling back to its English name. */
function panplayVariantLabel(array $variant, string $language): string
{
    $base = strtolower(explode('-', $language)[0]);
    return $variant['names'][strtolower($language)] ?? $variant['names'][$base] ?? $variant['name'];
}

/** Resolve a requested color scheme ('light'|'dark'|'auto') or fall back to the theme's own. */
function panplayResolveScheme(array $catalog, string $theme, string $requested): string
{
    $requested = strtolower(trim($requested));
    if (in_array($requested, ['light', 'dark', 'auto'], true)) {
        return $requested;
    }
    return $catalog[$theme]['scheme'] ?? 'dark';
}
