// Source chooser: laut.fm station search, and playing a file from the visitor's own device.
// (Entering a stream address is a plain GET form and needs no script.)
//
// A local file never leaves the browser: it is played through an object URL, so no upload,
// no server storage and no size limit apply. It is gone when the page is reloaded.

const SEARCH_MIN_CHARS = 2;
const SEARCH_DELAY_MS = 300;

export function init(core) {
    const { config, i18n, media, showView, setText, updateSong, setArtwork, setPlaybackStatus } = core;
    const root = document.querySelector('[data-panplay-source-chooser]');
    if (!root || !media) return;
    initSearch(root, config, i18n);
    initLocalFile(root, i18n, { media, showView, setText, updateSong, setArtwork, setPlaybackStatus, setMarquee: core.setMarquee, mediaState: core.mediaState });
}

// --- laut.fm station search ---------------------------------------------------

function initSearch(root, config, i18n) {
    const input = root.querySelector('[data-panplay-source-search]');
    const status = root.querySelector('[data-panplay-source-search-status]');
    const list = root.querySelector('[data-panplay-source-results]');
    if (!input || !status || !list) return;
    const relayUrl = config.relay?.enabled ? config.relay.url : '';
    let timer = 0;
    let sequence = 0;

    async function search(query) {
        if (relayUrl) {
            try {
                const url = new URL(relayUrl, window.location.href);
                url.searchParams.set('svc', 'lautsearch');
                url.searchParams.set('q', query);
                const response = await fetch(url.href, { credentials: 'same-origin' });
                if (response.status === 451) throw Object.assign(new Error('blocked'), { policyBlocked: true });
                if (response.ok) return response.json();
            } catch (error) {
                if (error.policyBlocked) throw error;
            }
        }
        const response = await fetch(`https://api.laut.fm/search/stations?limit=24&query=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(`laut.fm search returned ${response.status}`);
        return response.json();
    }

    // The API groups hits by what matched (name, genre, format ...): flatten, keep each station once.
    function stations(payload) {
        const seen = new Set();
        const found = [];
        (payload?.results || []).forEach((group) => (group.items || []).forEach((item) => {
            const station = item.station;
            if (station?.name && !seen.has(station.name) && station.active !== false) {
                seen.add(station.name);
                found.push(station);
            }
        }));
        return found;
    }

    function stationUrl(name) {
        const url = new URL(window.location.href);
        ['webstream', 'view', 'lfmstreambot'].forEach((key) => url.searchParams.delete(key));
        url.searchParams.set('lfmstream', name);
        return url.href;
    }

    function render(found) {
        list.replaceChildren(...found.map((station) => {
            const item = document.createElement('li');
            const link = document.createElement('a');
            link.className = 'panplay-source-station';
            link.href = stationUrl(station.name);
            const logo = document.createElement('img');
            logo.alt = '';
            logo.loading = 'lazy';
            logo.width = 56;
            logo.height = 56;
            logo.src = station.images?.station_80x80 || station.images?.station || '';
            const copy = document.createElement('span');
            const name = document.createElement('strong');
            name.textContent = station.display_name || station.name;
            const about = document.createElement('small');
            about.textContent = [station.format, station.description].filter((part) => part && String(part).trim()).join(' · ');
            copy.append(name, about);
            const genres = (station.genres || []).slice(0, 3).join(' · ');
            if (genres) {
                const tags = document.createElement('em');
                tags.textContent = genres;
                copy.append(tags);
            }
            link.append(logo, copy);
            item.append(link);
            return item;
        }));
    }

    async function run() {
        const query = input.value.trim();
        const mine = ++sequence;
        if (query.length < SEARCH_MIN_CHARS) {
            list.replaceChildren();
            status.textContent = '';
            return;
        }
        try {
            const found = stations(await search(query));
            if (mine !== sequence) return;
            render(found);
            status.textContent = found.length ? '' : (i18n.sourceSearchEmpty || 'Keine Sender gefunden.');
        } catch {
            if (mine !== sequence) return;
            list.replaceChildren();
            status.textContent = i18n.sourceSearchError || 'Die Suche ist gerade nicht erreichbar.';
        }
    }

    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(run, SEARCH_DELAY_MS);
    });
    if (input.value.trim().length >= SEARCH_MIN_CHARS) run(); // e.g. an unusable ?lfmstream= value
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            window.clearTimeout(timer);
            run();
        }
    });
}

// --- Local file ---------------------------------------------------------------

function initLocalFile(root, i18n, core) {
    const { media, showView, setText, updateSong, setArtwork, setPlaybackStatus, setMarquee, mediaState } = core;
    const fileInput = root.querySelector('[data-panplay-source-file]');
    const fileStatus = root.querySelector('[data-panplay-source-file-status]');
    if (!fileInput) return;
    let objectUrl = '';
    let coverUrl = '';

    const defaultHint = fileStatus?.textContent || '';
    fileInput.addEventListener('change', async () => {
        const file = fileInput.files?.[0];
        if (!file) return;
        if (file.type && media.canPlayType(file.type) === '') {
            if (fileStatus) fileStatus.textContent = i18n.sourceFileUnsupported || 'Dieses Dateiformat kann der Browser nicht abspielen.';
            return;
        }
        if (fileStatus) fileStatus.textContent = defaultHint;

        if (objectUrl) URL.revokeObjectURL(objectUrl);
        if (coverUrl) URL.revokeObjectURL(coverUrl);
        coverUrl = '';
        objectUrl = URL.createObjectURL(file);

        const tags = await readId3(file).catch(() => ({}));
        const title = tags.title || file.name.replace(/\.[^.]+$/, '');
        const artist = tags.artist || (i18n.sourceLocalLabel || 'Lokale Datei');
        if (tags.picture) coverUrl = URL.createObjectURL(new Blob([tags.picture.data], { type: tags.picture.mime }));

        media.src = objectUrl;
        leaveStationUi({ i18n, title, setMarquee, mediaState, showView });
        document.body.dataset.panplaySource = title;
        document.querySelectorAll('[data-panplay-play], [data-panplay-mute], [data-panplay-mobile-volume-toggle]').forEach((button) => { button.disabled = false; });
        document.querySelectorAll('[data-panplay-cast]').forEach((button) => { button.hidden = true; });

        setText('[data-panplay-title]', title);
        setText('[data-panplay-artist]', artist);
        if (coverUrl) {
            setArtwork('[data-panplay-cover]', '[data-panplay-cover-fallback]', coverUrl, title);
            setArtwork('[data-panplay-transport-art]', '[data-panplay-transport-art-fallback]', coverUrl, title);
        }
        updateSong({ title, artist: { name: artist }, album: tags.album || '', image: coverUrl, format: file.type || '' });

        showView('player', false);
        const url = new URL(window.location.href);
        url.searchParams.set('view', 'player');
        window.history.replaceState({ view: 'player' }, '', url);
        media.play().catch(() => setPlaybackStatus(i18n.startFailedStatus || 'Wiedergabe konnte nicht gestartet werden'));
    });
}

// A local file replaces the whole source in place, without a page reload: the interface must stop
// presenting the previous source (a station's logo, description, history, schedule, accent colour ...).
function leaveStationUi({ i18n, title, setMarquee, mediaState, showView }) {
    const previous = document.body.dataset.panplayMode;
    document.body.dataset.panplayMode = 'local';
    mediaState.song = null;
    document.dispatchEvent(new CustomEvent('panplay:sourcechange', { detail: { mode: 'local', previous } }));
    setMarquee?.('');

    // Header brand: no station logo or name any more.
    const label = i18n.sourceLocalLabel || 'Lokale Datei';
    document.querySelectorAll('[data-panplay-brand-image]').forEach((image) => { image.hidden = true; image.removeAttribute('src'); });
    document.querySelectorAll('[data-panplay-brand-note]').forEach((note) => { note.hidden = false; });
    document.querySelectorAll('[data-panplay-brand-label]').forEach((node) => { node.textContent = label; });
    const mobileLabel = document.querySelector('[data-panplay-mobile-label]');
    if (mobileLabel) mobileLabel.textContent = title;

    // Station covers and backgrounds back to the neutral note; a cover from the file is set afterwards.
    [['[data-panplay-cover]', '[data-panplay-cover-fallback]'], ['[data-panplay-transport-art]', '[data-panplay-transport-art-fallback]']].forEach(([imageSelector, fallbackSelector]) => {
        const image = document.querySelector(imageSelector);
        if (image) { image.hidden = true; image.removeAttribute('src'); }
        const fallback = document.querySelector(fallbackSelector);
        if (fallback) fallback.hidden = false;
    });
    document.querySelector('[data-panplay-background]')?.style.removeProperty('--panplay-station-background-image');

    // Views that only make sense for the previous source are hidden (see panplay.css) - leave them.
    const active = document.querySelector('[data-panplay-view-panel]:not([hidden])')?.dataset.panplayViewPanel;
    if (['history', 'schedule', 'station', 'fileinfo'].includes(active)) showView('player', false);
}

// --- Minimal ID3v2 reader (title, artist, album, cover) -------------------------

export async function readId3(file) {
    const header = new Uint8Array(await file.slice(0, 10).arrayBuffer());
    if (header.length < 10 || String.fromCharCode(header[0], header[1], header[2]) !== 'ID3') return {};
    const version = header[3];
    if (version !== 3 && version !== 4) return {};
    const size = (header[6] << 21) | (header[7] << 14) | (header[8] << 7) | header[9];
    if (size <= 0 || size > 12 * 1024 * 1024) return {};
    const data = new Uint8Array(await file.slice(10, 10 + size).arrayBuffer());
    const view = new DataView(data.buffer);
    const tags = {};
    let offset = 0;
    while (offset + 10 <= data.length) {
        const id = String.fromCharCode(data[offset], data[offset + 1], data[offset + 2], data[offset + 3]);
        if (!/^[A-Z0-9]{4}$/.test(id)) break;
        const frameSize = version === 4
            ? (data[offset + 4] << 21) | (data[offset + 5] << 14) | (data[offset + 6] << 7) | data[offset + 7]
            : view.getUint32(offset + 4);
        const body = data.subarray(offset + 10, offset + 10 + frameSize);
        if (frameSize <= 0 || offset + 10 + frameSize > data.length) break;
        if (id === 'TIT2') tags.title = decodeText(body);
        else if (id === 'TPE1') tags.artist = decodeText(body);
        else if (id === 'TALB') tags.album = decodeText(body);
        else if (id === 'APIC' && !tags.picture) tags.picture = decodePicture(body);
        offset += 10 + frameSize;
    }
    return tags;
}

function decoderFor(encoding) {
    if (encoding === 1) return new TextDecoder('utf-16');
    if (encoding === 2) return new TextDecoder('utf-16be');
    if (encoding === 3) return new TextDecoder('utf-8');
    return new TextDecoder('iso-8859-1');
}

function decodeText(body) {
    if (!body.length) return '';
    return decoderFor(body[0]).decode(body.subarray(1)).replace(/\0+$/g, '').replace(/\0/g, ' / ').trim();
}

function decodePicture(body) {
    if (body.length < 4) return null;
    const encoding = body[0];
    let position = 1;
    let mimeEnd = body.indexOf(0, position);
    if (mimeEnd < 0) return null;
    let mime = new TextDecoder('iso-8859-1').decode(body.subarray(position, mimeEnd)) || 'image/jpeg';
    if (!/^image\/(jpeg|png|webp|gif)$/i.test(mime)) mime = 'image/jpeg';
    position = mimeEnd + 2; // skip terminator and picture type
    const wide = encoding === 1 || encoding === 2;
    while (position < body.length) { // skip the description
        if (wide ? (body[position] === 0 && body[position + 1] === 0) : body[position] === 0) {
            position += wide ? 2 : 1;
            break;
        }
        position += wide ? 2 : 1;
    }
    const data = body.subarray(position);
    return data.length > 0 ? { mime, data } : null;
}
