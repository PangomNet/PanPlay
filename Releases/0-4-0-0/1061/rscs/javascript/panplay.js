import { initPwf } from '../pwf/pwf.js';
import { createTile } from './panplay-icons.js';

initPwf();

const body = document.body;
const bootstrapNode = document.getElementById('panplay-bootstrap');
let config = {};
try { config = JSON.parse(bootstrapNode?.textContent || '{}'); } catch { config = {}; }
const labels = config.labels || {};
// Strings the server already resolved through $lang/$ext_lang for the active
// language — see index.php's $clientI18n. JS has no direct access to the
// PHP translation arrays, so this bootstrap object is the bridge.
const i18n = config.i18n || {};
const stationId = config.station || '';
const mode = config.mode || 'none';
const media = document.getElementById('panplay-audio');
const params = new URLSearchParams(window.location.search);
const mobileLayout = window.matchMedia('(max-width: 48rem)');
const mediaState = {
    station: null,
    song: null,
    history: [],
    currentPlaylistKey: null,
    currentPlaylistName: '',
    cast: null,
    richContentAttempted: false,
    lastMediaMetadataSignature: null,
};

function cleanTrackTitle(value, artist = '') {
    const title = String(value || '').trim();
    const performer = String(artist || '').trim();
    if (!title || !performer) return title;
    const lowerTitle = title.toLocaleLowerCase();
    const lowerArtist = performer.toLocaleLowerCase();
    for (const separator of [' - ', ' – ', ' — ', ': ']) {
        const prefix = lowerArtist + separator;
        if (lowerTitle.startsWith(prefix)) return title.slice(performer.length + separator.length).trim();
    }
    return title;
}

function mobileViewLabel(view = body.dataset.panplayView || 'player') {
    if (view !== 'player') return labels[view] || labels.player || 'Player';
    if (body.dataset.panplayMode === 'local') return mediaState.song?.title || labels.player || 'Player';
    if (mode === 'laut.fm') return mediaState.station?.display_name || mediaState.station?.name || stationId || labels.player || 'Player';
    if (mode === 'Baseaudio') {
        const artist = mediaState.song?.artist?.name || '';
        return cleanTrackTitle(mediaState.song?.title || config.sourceName, artist) || labels.player || 'Player';
    }
    return labels.player || 'Player';
}

function updateMobileLabel(view = body.dataset.panplayView || 'player') {
    const mobileLabel = document.querySelector('[data-panplay-mobile-label]');
    if (mobileLabel) mobileLabel.textContent = mobileViewLabel(view);
}

// Browser tab title, like the earlier interfaces: "Artist - Title - PanPlay" while a track is known,
// otherwise "<page> · <station>".
function refreshDocumentTitle(view = body.dataset.panplayView || 'player') {
    const song = mediaState.song;
    const track = song?.title ? cleanTrackTitle(song.title, song.artist?.name || '') : '';
    if (track) {
        document.title = `${song.artist?.name ? `${song.artist.name} - ` : ''}${track} - PanPlay`;
        return;
    }
    document.title = `${labels[view] || 'PanPlay'} · ${mediaState.station?.display_name || config.sourceName || 'PanPlay'}`;
}

function showView(requestedView, updateHistory = true) {
    const panel = document.querySelector(`[data-panplay-view-panel="${CSS.escape(requestedView || '')}"]`);
    const view = panel ? requestedView : 'player';
    document.querySelectorAll('[data-panplay-view-panel]').forEach((item) => { item.hidden = item.dataset.panplayViewPanel !== view; });
    document.querySelectorAll('[data-panplay-route]').forEach((link) => {
        if (link.dataset.panplayRoute === view) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    });
    body.dataset.panplayView = view;
    // Nothing may leave the page frame scrolled: it clips with overflow hidden and cannot be scrolled back by hand.
    document.querySelectorAll('.pwf-app__main, .pwf-app__stage, .pwf-app__content').forEach((frame) => { frame.scrollTop = 0; frame.scrollLeft = 0; });
    updateMobileLabel(view);
    refreshDocumentTitle(view);
    if (updateHistory) {
        const url = new URL(window.location.href);
        url.searchParams.set('view', view);
        window.history.pushState({ view }, '', url);
    }
    document.querySelector('.pwf-app__mobile-pages')?.removeAttribute('open');
    document.dispatchEvent(new CustomEvent('panplay:viewchange', { detail: { view } }));
}

document.querySelectorAll('[data-panplay-route]').forEach((link) => {
    link.addEventListener('click', (event) => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        showView(link.dataset.panplayRoute);
    });
});
document.querySelector('[data-panplay-open-current]')?.addEventListener('click', () => {
    showView(mobileLayout.matches && body.dataset.panplayView === 'nowplaying' ? 'player' : 'nowplaying');
});
document.querySelector('[data-panplay-close-current]')?.addEventListener('click', () => showView('player'));
window.addEventListener('popstate', () => showView(new URL(window.location.href).searchParams.get('view') || 'player', false));

const themeSelect = document.querySelector('[data-panplay-theme-select]');
const variantSelect = document.querySelector('[data-panplay-variant-select]');
const variantField = document.querySelector('[data-panplay-variant-field]');
const schemeSelect = document.querySelector('[data-panplay-scheme-select]');
const themeCatalog = config.themes || {};

function fillVariantSelect(theme) {
    if (!variantSelect) return '';
    const variants = themeCatalog[theme]?.variants || [];
    variantSelect.replaceChildren(...variants.map((variant) => {
        const option = document.createElement('option');
        option.value = variant.id;
        option.textContent = variant.label;
        return option;
    }));
    if (variantField) variantField.hidden = variants.length === 0;
    return variants[0]?.id || '';
}

themeSelect?.addEventListener('change', () => {
    const theme = themeSelect.value;
    const root = document.documentElement;
    const stylesheet = document.getElementById('panplay-theme-stylesheet');
    if (stylesheet) stylesheet.href = `rscs/pwf/themes/${encodeURIComponent(theme)}.css${new URL(stylesheet.href).search}`;
    root.dataset.pwfTheme = theme;
    // A new theme starts in its own variant and in the color scheme of its original design.
    const variant = fillVariantSelect(theme);
    if (variant) root.dataset.pwfThemeVariant = variant; else delete root.dataset.pwfThemeVariant;
    const scheme = themeCatalog[theme]?.scheme;
    if (scheme) {
        root.dataset.pwfColorScheme = scheme;
        if (schemeSelect) schemeSelect.value = scheme;
    }
    const url = new URL(window.location.href);
    url.searchParams.set('theme', theme);
    if (variant) url.searchParams.set('variant', variant); else url.searchParams.delete('variant');
    if (scheme) url.searchParams.set('scheme', scheme);
    window.history.replaceState(window.history.state, '', url);
});
variantSelect?.addEventListener('change', () => {
    const root = document.documentElement;
    if (variantSelect.value) root.dataset.pwfThemeVariant = variantSelect.value; else delete root.dataset.pwfThemeVariant;
    const url = new URL(window.location.href);
    if (variantSelect.value) url.searchParams.set('variant', variantSelect.value); else url.searchParams.delete('variant');
    window.history.replaceState(window.history.state, '', url);
});
schemeSelect?.addEventListener('change', () => {
    document.documentElement.dataset.pwfColorScheme = schemeSelect.value;
    const url = new URL(window.location.href);
    url.searchParams.set('scheme', schemeSelect.value);
    window.history.replaceState(window.history.state, '', url);
});

const settingsForm = document.querySelector('[data-panplay-settings-form]');
const disableAll = document.querySelector('[data-panplay-disable-all]');
const featureSettings = [...document.querySelectorAll('[data-panplay-feature-setting]')];
function syncSettingsState() {
    featureSettings.forEach((control) => { control.disabled = Boolean(disableAll?.checked); });
}
disableAll?.addEventListener('change', syncSettingsState);
syncSettingsState();
settingsForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    const url = new URL(window.location.href);
    settingsForm.querySelectorAll('[name]').forEach((control) => {
        if (control instanceof HTMLInputElement && control.type === 'checkbox') {
            const checkedValue = control.dataset.panplayCheckedValue || 'y';
            const uncheckedValue = control.dataset.panplayUncheckedValue || 'n';
            url.searchParams.set(control.name, control.checked ? checkedValue : uncheckedValue);
        } else if (control.value) {
            url.searchParams.set(control.name, control.value);
        } else {
            url.searchParams.delete(control.name);
        }
    });
    url.searchParams.set('view', 'settings');
    window.location.assign(url);
});

function setText(selector, value) {
    const target = document.querySelector(selector);
    if (target && value != null && String(value).trim()) target.textContent = String(value).trim();
}

function setPlaybackStatus(text) {
    setText('[data-panplay-playback-status]', text);
}

function syncTransport() {
    if (!media) return;
    const paused = media.paused;
    const muted = media.muted || media.volume === 0;
    document.querySelectorAll('[data-panplay-icon-play]').forEach((icon) => icon.toggleAttribute('hidden', !paused));
    document.querySelectorAll('[data-panplay-icon-pause]').forEach((icon) => icon.toggleAttribute('hidden', paused));
    document.querySelectorAll('[data-panplay-icon-volume]').forEach((icon) => icon.toggleAttribute('hidden', muted));
    document.querySelectorAll('[data-panplay-icon-muted]').forEach((icon) => icon.toggleAttribute('hidden', !muted));
    document.querySelectorAll('[data-panplay-play]').forEach((button) => {
        button.setAttribute('aria-label', paused ? (i18n.playActionLabel || 'Wiedergabe starten') : (i18n.pauseActionLabel || 'Wiedergabe pausieren'));
    });
    document.querySelectorAll('[data-panplay-mute]').forEach((button) => {
        button.setAttribute('aria-label', muted ? (i18n.unmuteActionLabel || 'Ton einschalten') : (i18n.muteActionLabel || 'Stummschalten'));
        button.setAttribute('aria-pressed', String(muted));
    });
}

const volumeControls = [...document.querySelectorAll('[data-panplay-volume]')];
const mobileVolumeToggle = document.querySelector('[data-panplay-mobile-volume-toggle]');
const mobileVolumePanel = document.getElementById('panplay-mobile-volume');
function setMobileVolumeOpen(open) {
    if (!mobileVolumeToggle || !mobileVolumePanel) return;
    mobileVolumeToggle.setAttribute('aria-expanded', String(open));
    mobileVolumePanel.hidden = !open;
}
mobileVolumeToggle?.addEventListener('click', (event) => {
    event.stopPropagation();
    setMobileVolumeOpen(mobileVolumeToggle.getAttribute('aria-expanded') !== 'true');
});
mobileVolumePanel?.addEventListener('click', (event) => event.stopPropagation());
document.addEventListener('click', () => setMobileVolumeOpen(false));
if (typeof mobileLayout.addEventListener === 'function') mobileLayout.addEventListener('change', () => setMobileVolumeOpen(false));
else if (typeof mobileLayout.addListener === 'function') mobileLayout.addListener(() => setMobileVolumeOpen(false));

if (media) {
    if (volumeControls[0]) media.volume = Number(volumeControls[0].value);
    document.querySelectorAll('[data-panplay-play]').forEach((button) => {
        button.addEventListener('click', () => {
            if (media.paused) media.play().catch(() => setPlaybackStatus(i18n.startFailedStatus || 'Wiedergabe konnte nicht gestartet werden'));
            else media.pause();
        });
    });
    document.querySelectorAll('[data-panplay-mute]').forEach((button) => {
        button.addEventListener('click', () => { media.muted = !media.muted; syncTransport(); });
    });
    volumeControls.forEach((control) => control.addEventListener('input', () => {
        const value = Number(control.value);
        media.volume = value;
        media.muted = value === 0;
        volumeControls.forEach((other) => { if (other !== control) other.value = String(value); });
        syncTransport();
    }));
    media.addEventListener('volumechange', () => {
        volumeControls.forEach((control) => { control.value = String(media.volume); });
        syncTransport();
    });
    media.addEventListener('play', () => { setPlaybackStatus(i18n.playingStatus || 'Wiedergabe läuft'); syncTransport(); setMediaSessionPlaybackState('playing'); });
    media.addEventListener('pause', () => { setPlaybackStatus(i18n.pausedStatus || 'Pausiert'); syncTransport(); setMediaSessionPlaybackState('paused'); });
    media.addEventListener('waiting', () => { setPlaybackStatus(i18n.connectingStatus || 'Verbindung wird aufgebaut'); setMediaSessionPlaybackState('none'); });
    media.addEventListener('playing', () => { setPlaybackStatus(i18n.playingStatus || 'Wiedergabe läuft'); setMediaSessionPlaybackState('playing'); });
    media.addEventListener('error', () => setPlaybackStatus(i18n.errorStatus || 'Audioquelle nicht erreichbar'));
    syncTransport();
    if ('mediaSession' in navigator) {
        const register = (action, handler) => {
            try { navigator.mediaSession.setActionHandler(action, handler); }
            catch { /* Not every browser knows every action. */ }
        };
        register('play', () => media.play());
        register('pause', () => media.pause());
        register('stop', () => media.pause());
        // Seeking only makes sense for files, not for a live stream.
        const seekable = () => Number.isFinite(media.duration) && media.duration > 0;
        register('seekbackward', (details) => { if (seekable()) media.currentTime = Math.max(0, media.currentTime - (details.seekOffset || 10)); });
        register('seekforward', (details) => { if (seekable()) media.currentTime = Math.min(media.duration, media.currentTime + (details.seekOffset || 10)); });
        register('seekto', (details) => { if (seekable() && typeof details.seekTime === 'number') media.currentTime = details.seekTime; });
        const publishPosition = () => {
            if (!seekable()) return;
            try {
                navigator.mediaSession.setPositionState({ duration: media.duration, playbackRate: media.playbackRate || 1, position: Math.min(media.currentTime, media.duration) });
            } catch { /* Position state is optional. */ }
        };
        ['loadedmetadata', 'durationchange', 'seeked', 'ratechange', 'play', 'pause'].forEach((name) => media.addEventListener(name, publishPosition));
    }
}

// Keyboard shortcuts modelled on YouTube / YouTube Music: K or Space play/pause, M mute, Up/Down volume,
// Left/Right 5 s and J/L 10 s (files only), 0-9 jump to 0-90 %, Home to the start.
// Seek bar above the player bar: only shown while the source has a known length (files, finite
// streams); a live stream has no duration and so no bar.
function initSeekBar() {
    const bar = document.querySelector('[data-panplay-seek]');
    const range = bar?.querySelector('[data-panplay-seek-range]');
    const current = bar?.querySelector('[data-panplay-seek-current]');
    const total = bar?.querySelector('[data-panplay-seek-total]');
    if (!bar || !range || !current || !total) return;
    let dragging = false;
    const format = (seconds) => {
        const whole = Math.max(0, Math.floor(seconds));
        const h = Math.floor(whole / 3600);
        const m = Math.floor((whole % 3600) / 60);
        const s = String(whole % 60).padStart(2, '0');
        return h > 0 ? `${h}:${String(m).padStart(2, '0')}:${s}` : `${m}:${s}`;
    };
    const known = () => Number.isFinite(media.duration) && media.duration > 0;
    const sync = () => {
        const on = known();
        bar.hidden = !on;
        if (!on) return;
        total.textContent = format(media.duration);
        if (!dragging) {
            range.value = String(Math.round((media.currentTime / media.duration) * 1000));
            current.textContent = format(media.currentTime);
        }
        range.setAttribute('aria-valuetext', `${format(media.currentTime)} / ${format(media.duration)}`);
        range.style.setProperty('--panplay-seek-fill', `${Number(range.value) / 10}%`);
    };
    range.addEventListener('input', () => {
        if (!known()) return;
        dragging = true;
        const target = (Number(range.value) / 1000) * media.duration;
        current.textContent = format(target);
        range.style.setProperty('--panplay-seek-fill', `${Number(range.value) / 10}%`);
        media.currentTime = target;
    });
    range.addEventListener('change', () => { dragging = false; sync(); });
    ['loadedmetadata', 'durationchange', 'timeupdate', 'seeked', 'emptied', 'ended'].forEach((name) => media.addEventListener(name, sync));
    sync();
}

function initKeyboardShortcuts() {
    if (!media) return;
    const osd = document.createElement('div');
    osd.className = 'panplay-osd';
    osd.setAttribute('role', 'status');
    osd.setAttribute('aria-live', 'polite');
    document.body.append(osd);
    let osdTimer = 0;
    const show = (text) => {
        osd.textContent = text;
        osd.classList.add('is-on');
        window.clearTimeout(osdTimer);
        osdTimer = window.setTimeout(() => osd.classList.remove('is-on'), 1100);
    };
    const seekable = () => Number.isFinite(media.duration) && media.duration > 0;
    const seekBy = (seconds) => {
        if (!seekable()) return;
        media.currentTime = Math.min(media.duration, Math.max(0, media.currentTime + seconds));
        show(`${seconds > 0 ? '+' : '−'}${Math.abs(seconds)} s`);
    };
    const setVolume = (value) => {
        media.volume = Math.min(1, Math.max(0, value));
        media.muted = media.volume === 0;
        show(media.muted ? (i18n.muteActionLabel || 'Stumm') : `${i18n.volumeLabel || 'Lautstärke'} ${Math.round(media.volume * 100)} %`);
    };
    const hasSource = () => Boolean(media.currentSrc || media.getAttribute('src'));

    document.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.isComposing || event.ctrlKey || event.altKey || event.metaKey) return;
        const target = event.target instanceof Element ? event.target : null;
        const typing = target?.closest('input:not([type="range"]):not([type="checkbox"]):not([type="radio"]):not([type="button"]), textarea, select, [contenteditable="true"]');
        if (typing) return;
        const onSlider = Boolean(target?.closest('input[type="range"]'));
        const onControl = Boolean(target?.closest('button, a, summary, [role="button"]'));
        const key = event.key;
        let handled = true;

        if (key === 'k' || key === 'K' || (key === ' ' && !onControl)) {
            if (!hasSource()) return;
            const starting = media.paused;
            if (starting) media.play().catch(() => {}); else media.pause();
            show(starting ? (i18n.playingStatus || 'Wiedergabe') : (i18n.pausedStatus || 'Pausiert'));
        } else if (key === 'm' || key === 'M') {
            if (media.muted || media.volume === 0) {
                media.muted = false;
                if (media.volume === 0) media.volume = 0.5;
                show(`${i18n.volumeLabel || 'Lautstärke'} ${Math.round(media.volume * 100)} %`);
            } else {
                media.muted = true;
                show(i18n.muteActionLabel || 'Stumm');
            }
        } else if ((key === 'ArrowUp' || key === 'ArrowDown') && !onSlider) {
            setVolume((media.muted ? 0 : media.volume) + (key === 'ArrowUp' ? 0.05 : -0.05));
        } else if ((key === 'ArrowLeft' || key === 'ArrowRight') && !onSlider && seekable()) {
            seekBy(key === 'ArrowRight' ? 5 : -5);
        } else if ((key === 'j' || key === 'J') && seekable()) {
            seekBy(-10);
        } else if ((key === 'l' || key === 'L') && seekable()) {
            seekBy(10);
        } else if (/^[0-9]$/.test(key) && seekable() && !onSlider) {
            media.currentTime = media.duration * (Number(key) / 10);
            show(`${Number(key) * 10} %`);
        } else if (key === 'Home' && seekable() && !onSlider) {
            media.currentTime = 0;
            show('0:00');
        } else {
            handled = false;
        }
        if (handled) event.preventDefault();
    });
}

// Long track titles / artists sway back and forth when they do not fit (as with stop names in Bussi):
// the text sits in .panplay-swing > .panplay-swing__in, the animation distance is the overflow.
function fitSwing(wrap) {
    const inner = wrap.firstElementChild;
    if (!inner || !wrap.clientWidth) return;
    const over = inner.scrollWidth - wrap.clientWidth;
    const swings = over > 2;
    wrap.classList.toggle('is-swinging', swings);
    if (swings) {
        wrap.style.setProperty('--panplay-swing-over', `-${over}px`);
        wrap.style.setProperty('--panplay-swing-duration', `${Math.max(6, over / 18 + 4).toFixed(1)}s`);
        wrap.title = inner.textContent;
    } else {
        wrap.removeAttribute('title');
    }
}

function initSwing() {
    document.querySelectorAll('.panplay-swing').forEach((wrap) => {
        const refit = () => window.requestAnimationFrame(() => fitSwing(wrap));
        // New text restarts the motion from the beginning; unchanged text must not.
        new MutationObserver(refit).observe(wrap, { childList: true, characterData: true, subtree: true });
        if ('ResizeObserver' in window) new ResizeObserver(refit).observe(wrap);
        refit();
    });
}
initSwing();

// Marquee: a PWF divider strip above the player bar that scrolls a line of text (the station
// description). It stands still, centered, when the text fits, and for reduced motion.
const marqueeBar = document.querySelector('[data-panplay-marquee]');
const marqueeTrack = document.querySelector('[data-panplay-marquee-track]');
const MARQUEE_SPEED = 55; // pixels per second
let marqueeText = '';

function layoutMarquee() {
    if (!marqueeBar || !marqueeTrack || !marqueeText) return;
    const first = marqueeTrack.firstElementChild;
    if (!first) return;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fits = first.scrollWidth <= marqueeBar.clientWidth - 32;
    const still = fits || reduced;
    marqueeBar.classList.toggle('is-still', still);
    marqueeBar.classList.toggle('is-fitting', fits);
    marqueeTrack.lastElementChild.hidden = still;
    marqueeTrack.style.setProperty('--panplay-marquee-duration', `${Math.max(12, Math.round(first.scrollWidth / MARQUEE_SPEED))}s`);
}

function setMarquee(text) {
    if (!marqueeBar || !marqueeTrack) return;
    const clean = String(text || '').replace(/\s+/g, ' ').trim();
    if (clean === marqueeText) return;
    marqueeText = clean;
    if (!clean) {
        marqueeBar.hidden = true;
        marqueeTrack.replaceChildren();
        return;
    }
    const make = (hidden) => {
        const item = document.createElement('span');
        item.className = 'panplay-marquee__item';
        item.textContent = clean;
        if (hidden) item.setAttribute('aria-hidden', 'true');
        return item;
    };
    marqueeTrack.replaceChildren(make(false), make(true));
    marqueeBar.hidden = false;
    window.requestAnimationFrame(layoutMarquee);
}
window.addEventListener('resize', layoutMarquee);

function setMediaSessionPlaybackState(state) {
    // Keeping navigator.mediaSession.playbackState in sync with the actual
    // <audio> element is what makes lock-screen/notification controls stay
    // reliable — without it, some platforms intermittently show a stale or
    // wrong play/pause state and can drop the metadata entirely. PanPlay
    // 0.1.1.0 "Everlasting" never had this problem because it re-rendered the
    // whole MediaMetadata object from scratch on every poll; the PWF rebuild
    // updates it more surgically, so playbackState has to be maintained explicitly.
    if ('mediaSession' in navigator) {
        try { navigator.mediaSession.playbackState = state; } catch { /* Unsupported on some older browsers. */ }
    }
}

function normalizeList(value) {
    if (Array.isArray(value)) return value.map((item) => String(typeof item === 'object' ? (item.name || item.display_name || '') : item).trim()).filter(Boolean);
    if (typeof value === 'string') return value.split(/[,;]+/).map((item) => item.trim()).filter(Boolean);
    if (value && typeof value === 'object') return [value.name || value.display_name || ''].filter(Boolean);
    return [];
}

function setArtwork(selector, fallbackSelector, url, alt) {
    const image = document.querySelector(selector);
    const fallback = fallbackSelector ? document.querySelector(fallbackSelector) : null;
    if (!image || !url) return;
    image.src = url;
    image.alt = alt || '';
    image.hidden = false;
    if (fallback) fallback.hidden = true;
}

function currentArtwork() {
    return mediaState.song?.artist?.image || mediaState.song?.artist?.thumb || mediaState.song?.image
        || mediaState.station?.images?.station_640x640 || mediaState.station?.images?.station || config.baseaudio?.artwork_data_uri || '';
}

function updateMediaMetadata() {
    if (!('mediaSession' in navigator)) return;
    const song = mediaState.song || {};
    const station = mediaState.station;
    const artwork = currentArtwork();
    const title = song.title || config.sourceName || 'PanPlay';
    const artist = song.artist?.name || station?.display_name || '';
    const album = song.album || station?.current_playlist?.name || '';
    // Same title/artist/album/artwork as last time: skip re-creating MediaMetadata.
    // Recreating it every ~30s (refreshLautNowPlaying) even with unchanged data is
    // what made lock-screen artwork/controls flicker or briefly drop on some
    // platforms compared to Everlasting's simpler, less frequent DOM-polling approach.
    const signature = `${title} | ${artist} | ${album} | ${artwork}`;
    if (mediaState.lastMediaMetadataSignature === signature) return;
    mediaState.lastMediaMetadataSignature = signature;
    // Everlasting declared the same artwork URL under several `sizes` entries
    // (96x96/128x128/256x256/512x512) instead of a single sizeless entry — several
    // platforms pick the wrong image or silently drop artwork without `sizes` set.
    // Replicating that here restores the more reliable Everlasting behavior.
    const artworkSizes = ['96x96', '128x128', '256x256', '512x512'];
    navigator.mediaSession.metadata = new MediaMetadata({
        title,
        artist,
        album,
        artwork: artwork ? artworkSizes.map((sizes) => ({ src: artwork, sizes })) : [],
    });
}

function appendFact(list, label, value, href = '') {
    if (!list || value == null || !String(value).trim()) return;
    const row = document.createElement('div');
    const term = document.createElement('dt');
    const detail = document.createElement('dd');
    term.textContent = label;
    if (href) {
        const link = document.createElement('a');
        link.href = href;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.textContent = String(value).trim();
        detail.append(link);
    } else {
        detail.textContent = String(value).trim();
    }
    row.append(term, detail);
    list.append(row);
}

function formatDuration(value) {
    const seconds = Number(value);
    if (!Number.isFinite(seconds) || seconds < 0) return value || '';
    const rounded = Math.round(seconds);
    const hours = Math.floor(rounded / 3600);
    const minutes = Math.floor((rounded % 3600) / 60);
    const remaining = rounded % 60;
    return hours > 0
        ? `${hours}:${String(minutes).padStart(2, '0')}:${String(remaining).padStart(2, '0')}`
        : `${minutes}:${String(remaining).padStart(2, '0')}`;
}

function formatDateTime(value) {
    if (typeof value !== 'string' || !value) return '';
    const parsed = new Date(value);
    return Number.isNaN(parsed.valueOf()) ? '' : parsed.toLocaleString();
}

function updateCurrentDetail(song, title, artist, artwork) {
    setText('[data-panplay-current-title]', title);
    setText('[data-panplay-current-artist]', artist);
    setArtwork('[data-panplay-current-art]', '[data-panplay-current-art-fallback]', artwork, `${i18n.artworkAltPrefix || 'Bild zu'} ${artist}`);
    const facts = document.querySelector('[data-panplay-current-facts]');
    if (facts) {
        facts.replaceChildren();
        appendFact(facts, i18n.factAlbumLabel || 'Album', song.album);
        appendFact(facts, i18n.factGenreLabel || 'Genre', song.genre, song.genre && mode === 'laut.fm' ? `https://www.last.fm/tag/${encodeURIComponent(song.genre)}` : '');
        appendFact(facts, i18n.factDurationLabel || 'Dauer', formatDuration(song.length || song.duration));
        appendFact(facts, i18n.factYearLabel || 'Jahr', song.year || song.releaseyear);
        appendFact(facts, i18n.factFormatLabel || 'Format', song.format);
        appendFact(facts, i18n.factCodecLabel || 'Codec', song.codec);
        appendFact(facts, i18n.factStartedLabel || 'Gestartet', formatDateTime(song.started_at));
        appendFact(facts, i18n.factEndsLabel || 'Endet', formatDateTime(song.ends_at));
        appendFact(facts, i18n.songAddedLabel || 'Zu laut.fm hinzugefügt', formatDateTime(song.created_at));
    }
}

function updateSong(song) {
    mediaState.song = song || mediaState.song || {};
    const activeSong = mediaState.song;
    const artist = activeSong.artist?.name || mediaState.station?.display_name || mode;
    const title = cleanTrackTitle(activeSong.title || mediaState.station?.display_name || config.sourceName || 'PanPlay', activeSong.artist?.name || '');
    const artwork = currentArtwork();
    setText('[data-panplay-title]', title);
    setText('[data-panplay-artist]', artist);
    setText('[data-panplay-transport-title]', title);
    setText('[data-panplay-transport-artist]', artist);
    updateMobileLabel();
    setArtwork('[data-panplay-transport-art]', '[data-panplay-transport-art-fallback]', artwork, `${i18n.artworkAltPrefix || 'Bild zu'} ${artist}`);
    updateCurrentDetail(activeSong, title, artist, artwork);
    updateTrackShare(title, artist);
    updateMediaMetadata();
    refreshDocumentTitle();
    document.dispatchEvent(new CustomEvent('panplay:songchange', {
        detail: { song: activeSong, title, artist, artwork },
    }));
}

function canonicalPlayerUrl() {
    const url = new URL(window.location.href);
    url.searchParams.set('view', 'player');
    return url.href;
}

function shareButton(element, iconId, label) {
    element.classList.add('pwf-button', 'panplay-share-button');
    const icon = createTile(iconId, 'color');
    if (icon) element.append(icon);
    const caption = document.createElement('span');
    caption.textContent = label;
    element.append(caption);
    return element;
}

function populateShareActions(type, text, url) {
    const target = document.querySelector(`[data-panplay-share-actions="${type}"]`);
    if (!target) return;
    target.replaceChildren();
    if (navigator.share) {
        const native = shareButton(document.createElement('button'), 'share', i18n.shareNativeButton || 'Teilen');
        native.type = 'button';
        native.classList.add('pwf-button--primary');
        native.addEventListener('click', () => navigator.share({ title: 'PanPlay', text, url }).catch(() => {}));
        target.append(native);
    }
    const copy = shareButton(document.createElement('button'), 'copy', i18n.shareCopyLink || 'Link kopieren');
    copy.type = 'button';
    copy.addEventListener('click', async () => {
        const label = copy.querySelector('span');
        const original = i18n.shareCopyLink || 'Link kopieren';
        try {
            await navigator.clipboard.writeText(url);
            label.textContent = i18n.shareLinkCopied || 'Link kopiert';
        } catch {
            window.prompt(original, url);
        }
        window.setTimeout(() => { label.textContent = original; }, 2200);
    });
    target.append(copy);
    const encodedText = encodeURIComponent(text);
    const encodedUrl = encodeURIComponent(url);
    const services = [
        ['x', 'X', `https://x.com/intent/post?text=${encodedText}&url=${encodedUrl}`],
        ['bluesky', 'Bluesky', `https://bsky.app/intent/compose?text=${encodeURIComponent(`${text} ${url}`)}`],
        ['facebook', 'Facebook', `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`],
        ['whatsapp', 'WhatsApp', `https://wa.me/?text=${encodeURIComponent(`${text} ${url}`)}`],
        ['telegram', 'Telegram', `https://t.me/share/url?url=${encodedUrl}&text=${encodedText}`],
        ['email', 'E-Mail', `mailto:?subject=${encodeURIComponent('PanPlay')}&body=${encodeURIComponent(`${text}\n${url}`)}`],
    ];
    services.forEach(([icon, label, href]) => {
        const link = shareButton(document.createElement('a'), icon, label);
        link.href = href;
        link.target = icon === 'email' ? '_self' : '_blank';
        link.rel = 'noopener noreferrer';
        target.append(link);
    });
}

function updateTrackShare(title, artist) {
    const text = artist ? `${artist} – ${title}` : title;
    setText('[data-panplay-share-track-label]', text);
    const prefix = i18n.shareTrackIntentPrefix || 'Ich höre gerade';
    const suffix = i18n.shareTrackIntentSuffix || 'mit PanPlay.';
    populateShareActions('track', `${prefix} ${text} ${suffix}`, canonicalPlayerUrl());
}

function initShare() {
    populateShareActions('page', i18n.sharePageIntentText || 'Diesen Player mit PanPlay öffnen.', canonicalPlayerUrl());
    const song = mediaState.song;
    updateTrackShare(song?.title || config.sourceName || 'PanPlay', song?.artist?.name || '');
}

function initPlaylistDownloads() {
    const target = document.querySelector('[data-panplay-service-links]');
    if (!target || !config.streamUrl) return;
    const files = [
        ['M3U-Playlist', '#EXTM3U\n' + config.streamUrl + '\n', 'audio/x-mpegurl', 'panplay.m3u'],
        ['PLS-Playlist', `[playlist]\nNumberOfEntries=1\nFile1=${config.streamUrl}\nTitle1=${config.sourceName || 'PanPlay'}\nVersion=2\n`, 'audio/x-scpls', 'panplay.pls'],
    ];
    files.forEach(([label, content, mime, filename]) => {
        const link = document.createElement('a');
        link.className = 'pwf-button';
        link.href = `data:${mime};charset=utf-8,${encodeURIComponent(content)}`;
        link.download = filename;
        link.textContent = label;
        target.append(link);
    });
}

function initCast() {
    const buttons = [...document.querySelectorAll('[data-panplay-cast]')];
    if (!buttons.length || !media?.src) return;
    let checks = 0;
    const syncAvailability = () => {
        checks += 1;
        if (!mediaState.cast && typeof window.Castjs === 'function') {
            try { mediaState.cast = new window.Castjs({ receiver: 'DA6AE6DC' }); }
            catch (error) { console.warn('PanPlay Cast initialization failed:', error); }
        }
        buttons.forEach((button) => { button.hidden = !(mediaState.cast?.available); });
        if (checks >= 60 && !mediaState.cast?.available) window.clearInterval(timer);
    };
    const timer = window.setInterval(syncAvailability, 500);
    syncAvailability();
    buttons.forEach((button) => button.addEventListener('click', () => {
        if (!mediaState.cast?.available) return;
        mediaState.cast.cast(media.currentSrc || media.src, {
            poster: currentArtwork(),
            title: cleanTrackTitle(mediaState.song?.title || config.sourceName || 'PanPlay', mediaState.song?.artist?.name || ''),
            description: mediaState.song?.artist?.name || mediaState.station?.display_name || 'PanPlay',
        });
    }));
}

initKeyboardShortcuts();
initSeekBar();
initShare();
initPlaylistDownloads();
initCast();

export {
    config,
    i18n,
    stationId,
    params,
    mediaState,
    media,
    showView,
    setText,
    setPlaybackStatus,
    normalizeList,
    setArtwork,
    currentArtwork,
    updateMediaMetadata,
    updateSong,
    appendFact,
    formatDuration,
    formatDateTime,
    setMarquee,
};
