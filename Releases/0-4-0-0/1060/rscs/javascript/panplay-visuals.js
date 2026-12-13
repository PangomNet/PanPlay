// Ambient cover-art background and audio visualizations.
//
// Ambient background (?bgart=y): the cover of what is playing, blurred, slowly swaying and,
// when the audio can be analyzed, pulsing with the bass. A new cover fades in over the old one.
//
// Visualizations (?visual=alchemy|battery|bars|orbs|geist|boom): three.js shaders behind the
// player, driven by the Web Audio analyser. Presets change with a soft fade.
//
// Audio analysis needs the audio to be readable: same-origin (local file, relayed stream) or a
// server that sends CORS headers (laut.fm stations do; index.php then sets crossorigin on the
// element). If a source does not allow it, playback continues untouched and the visualization
// runs on a synthetic signal instead of real audio.

const THREE_URL = new URL('../vendor/three/three.module.js', import.meta.url).href;
const SPECTRUM_SIZE = 256;
const RENDER_SCALE = 0.5;
const FADE_MS = 450;
const IDLE_STOP_MS = 2500;

export function init(core) {
    const { config, media, i18n } = core;
    const settings = config.visuals || {};
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const main = document.querySelector('.pwf-app__main');
    if (!main || !media) return;

    const audio = createAudioEngine(media, settings);
    if (settings.bgArt) initAmbient(main, core, audio, reducedMotion);
    initVisualizer(main, core, audio, settings, i18n, reducedMotion);
}

// --- Audio analysis -----------------------------------------------------------------------------

function createAudioEngine(media, settings) {
    const engine = {
        mode: 'idle', // idle | real | synthetic
        spec: new Uint8Array(SPECTRUM_SIZE),
        peak: new Uint8Array(SPECTRUM_SIZE),
        wave: new Uint8Array(SPECTRUM_SIZE).fill(128),
        bass: 0, mid: 0, treble: 0, level: 0, beat: 0,
        ensure, update,
    };
    let context = null;
    let analyser = null;
    let freq = null;
    let time = null;
    let corsFailed = false;
    let bassAverage = 0;
    let lastBeat = 0;

    // A crossorigin attribute makes sources without CORS headers fail outright; fall back to plain playback.
    let lastPlayRequest = 0;
    media.addEventListener('play', () => { lastPlayRequest = performance.now(); });
    media.addEventListener('error', () => {
        if (media.crossOrigin !== 'anonymous' || context) return;
        corsFailed = true;
        const resume = !media.paused || performance.now() - lastPlayRequest < 20000;
        media.removeAttribute('crossorigin');
        media.load();
        if (resume) media.play().catch(() => {});
    });

    function canTap() {
        const source = media.currentSrc || media.src;
        if (!source) return false;
        if (source.startsWith('blob:') || source.startsWith('data:')) return true;
        try {
            if (new URL(source, window.location.href).origin === window.location.origin) return true;
        } catch { return false; }
        return media.crossOrigin === 'anonymous' && !corsFailed;
    }

    async function ensure() {
        if (engine.mode === 'real') {
            if (context.state === 'suspended') await context.resume().catch(() => {});
            return;
        }
        if (!canTap()) { engine.mode = 'synthetic'; return; }
        try {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            context = new AudioContextClass();
            const source = context.createMediaElementSource(media);
            analyser = context.createAnalyser();
            analyser.fftSize = 1024;
            analyser.smoothingTimeConstant = 0.72;
            source.connect(analyser);
            analyser.connect(context.destination);
            freq = new Uint8Array(analyser.frequencyBinCount);
            time = new Uint8Array(analyser.fftSize);
            await context.resume().catch(() => {});
            engine.mode = 'real';
        } catch {
            engine.mode = 'synthetic';
        }
    }

    const smooth = (current, target) => current + (target - current) * (target > current ? 0.55 : 0.12);

    function update(seconds, delta) {
        let bass;
        let mid;
        let treble;
        if (engine.mode === 'real' && analyser) {
            analyser.getByteFrequencyData(freq);
            analyser.getByteTimeDomainData(time);
            for (let i = 0; i < SPECTRUM_SIZE; i += 1) {
                // Logarithmic read-out: more resolution where music has its energy.
                engine.spec[i] = freq[Math.min(freq.length - 1, Math.floor(Math.pow(i / (SPECTRUM_SIZE - 1), 2) * (freq.length - 1)))];
                engine.wave[i] = time[Math.floor(i * (time.length / SPECTRUM_SIZE))];
            }
            bass = mean(freq, 0, 6) / 255;
            mid = mean(freq, 6, 64) / 255;
            treble = mean(freq, 64, 250) / 255;
        } else {
            // Synthetic signal: a steady pulse with moving bands. Not the real audio.
            const playing = !media.paused;
            const pulse = playing ? Math.pow(Math.max(0, Math.sin(seconds * 3.9)), 6) : 0;
            const gain = playing ? 1 : 0.08;
            for (let i = 0; i < SPECTRUM_SIZE; i += 1) {
                const x = i / SPECTRUM_SIZE;
                const band = 0.5 + 0.5 * Math.sin(seconds * (1.3 + x * 4.0) + i * 0.37);
                engine.spec[i] = Math.min(255, 255 * gain * (1 - x * 0.8) * (0.25 + 0.55 * band + 0.4 * pulse * (1 - x)));
                engine.wave[i] = 128 + 60 * gain * Math.sin(i * 0.21 + seconds * 5 + pulse * 3) * (0.5 + 0.5 * Math.sin(i * 0.05 + seconds));
            }
            bass = gain * (0.25 + 0.6 * pulse);
            mid = gain * (0.3 + 0.2 * Math.sin(seconds * 1.7));
            treble = gain * (0.2 + 0.15 * Math.sin(seconds * 2.9));
        }
        engine.bass = smooth(engine.bass, bass);
        engine.mid = smooth(engine.mid, mid);
        engine.treble = smooth(engine.treble, treble);
        engine.level = (engine.bass + engine.mid + engine.treble) / 3;
        for (let i = 0; i < SPECTRUM_SIZE; i += 1) {
            engine.peak[i] = Math.max(engine.spec[i], engine.peak[i] - delta * 90);
        }
        // Beat: bass clearly above its recent average.
        bassAverage += (engine.bass - bassAverage) * Math.min(1, delta * 1.5);
        if (engine.bass > bassAverage * 1.25 + 0.06 && seconds - lastBeat > 0.28) {
            engine.beat = 1;
            lastBeat = seconds;
        }
        engine.beat = Math.max(0, engine.beat - delta * 3.2);
    }

    return engine;
}

function mean(array, from, to) {
    let sum = 0;
    for (let i = from; i < to; i += 1) sum += array[i];
    return sum / (to - from);
}

// --- Ambient background -------------------------------------------------------------------------

function initAmbient(main, core, audio, reducedMotion) {
    const root = document.createElement('div');
    root.className = 'panplay-ambient';
    root.setAttribute('aria-hidden', 'true');
    const layers = [document.createElement('div'), document.createElement('div')];
    layers.forEach((layer) => { layer.className = 'panplay-ambient__layer'; root.append(layer); });
    main.prepend(root);
    document.body.classList.add('panplay-ambient-on');
    if (reducedMotion) root.classList.add('is-still');

    let active = -1;
    let current = '';
    let requested = 0;

    function show(url) {
        if (url === current) return;
        current = url;
        const ticket = ++requested;
        if (!url) {
            layers.forEach((layer) => layer.classList.remove('is-visible'));
            active = -1;
            return;
        }
        const probe = new Image();
        probe.onload = () => {
            if (ticket !== requested) return;
            const next = active === 0 ? 1 : 0;
            layers[next].style.backgroundImage = `url(${JSON.stringify(url)})`;
            layers[next].classList.add('is-visible');
            if (active >= 0) layers[active].classList.remove('is-visible');
            active = next;
        };
        probe.onerror = () => { if (ticket === requested) show(''); };
        probe.src = url;
    }

    function coverFromPage() {
        const cover = document.querySelector('[data-panplay-cover]');
        return cover && !cover.hidden && cover.getAttribute('src') ? cover.src : '';
    }

    document.addEventListener('panplay:songchange', (event) => show(event.detail?.artwork || coverFromPage() || core.currentArtwork?.() || ''));
    const cover = document.querySelector('[data-panplay-cover]');
    if (cover) new MutationObserver(() => show(coverFromPage() || core.currentArtwork?.() || '')).observe(cover, { attributes: true, attributeFilter: ['src', 'hidden'] });
    show(coverFromPage() || core.currentArtwork?.() || '');

    // The sway is CSS. With real audio the whole layer also breathes with the bass.
    if (!reducedMotion) {
        let smoothed = 0;
        const tick = () => {
            if (audio.mode === 'real' && !core.media.paused) {
                smoothed += (audio.bass - smoothed) * 0.2;
                root.style.setProperty('--panplay-pulse', smoothed.toFixed(3));
            }
            window.requestAnimationFrame(tick);
        };
        window.requestAnimationFrame(tick);
    }
}

// --- Visualizer ---------------------------------------------------------------------------------

function initVisualizer(main, core, audio, settings, i18n, reducedMotion) {
    const { media } = core;
    const presetIds = settings.presets || [];
    const names = settings.names || {};
    const picker = document.querySelector('[data-panplay-visual-select]');
    const note = document.querySelector('[data-panplay-visual-note]');
    const controls = document.querySelector('[data-panplay-visual-controls]');
    if (reducedMotion || !presetIds.length) {
        if (controls) controls.hidden = true;
        return;
    }

    let current = presetIds.includes(settings.visual) ? settings.visual : 'off';
    let canvas = null;
    let engine3d = null; // set once three.js has loaded
    let running = false;
    let idleSince = 0;
    let lastFrame = 0;
    let loading = null;
    let unavailable = false;

    const label = (id) => (id === 'off' ? (names.off || 'Aus') : (names[id] || id));
    const syncLabel = () => {
        if (picker) picker.value = current;
    };
    const syncNote = () => {
        if (!note) return;
        const synthetic = current !== 'off' && audio.mode === 'synthetic';
        note.hidden = !(synthetic || unavailable);
        note.textContent = unavailable ? (i18n.visualUnavailable || '') : (synthetic ? (i18n.visualSynthetic || '') : '');
    };

    function setUrl(id) {
        const url = new URL(window.location.href);
        if (id === 'off') url.searchParams.delete('visual'); else url.searchParams.set('visual', id);
        window.history.replaceState(window.history.state, '', url);
        return url;
    }

    async function load() {
        if (engine3d) return engine3d;
        if (loading) return loading;
        loading = (async () => {
            try {
                const THREE = await import(THREE_URL);
                const presets = await import(new URL('./panplay-visual-presets.js', import.meta.url).href);
                canvas = document.createElement('canvas');
                canvas.className = 'panplay-visual';
                canvas.setAttribute('aria-hidden', 'true');
                main.insertBefore(canvas, main.querySelector('.pwf-app__stage'));
                const renderer = new THREE.WebGLRenderer({ canvas, antialias: false, alpha: false, powerPreference: 'low-power' });
                renderer.setPixelRatio(1);
                engine3d = buildEngine(THREE, presets, renderer);
                return engine3d;
            } catch (error) {
                console.warn('PanPlay visualization unavailable:', error);
                unavailable = true;
                return null;
            }
        })();
        return loading;
    }

    function buildEngine(THREE, presets, renderer) {
        const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
        const geometry = new THREE.PlaneGeometry(2, 2);
        const makeTexture = () => {
            const texture = new THREE.DataTexture(new Uint8Array(SPECTRUM_SIZE), SPECTRUM_SIZE, 1, THREE.RedFormat, THREE.UnsignedByteType);
            texture.minFilter = THREE.LinearFilter;
            texture.magFilter = THREE.LinearFilter;
            texture.needsUpdate = true;
            return texture;
        };
        const textures = { spec: makeTexture(), peak: makeTexture(), wave: makeTexture() };
        const uniforms = {
            uTime: { value: 0 }, uRes: { value: new THREE.Vector2(1, 1) },
            uBass: { value: 0 }, uMid: { value: 0 }, uTreble: { value: 0 }, uLevel: { value: 0 }, uBeat: { value: 0 },
            uSpec: { value: textures.spec }, uPeak: { value: textures.peak }, uWave: { value: textures.wave },
            uPrev: { value: null },
        };
        const scene = new THREE.Scene();
        const quad = new THREE.Mesh(geometry, new THREE.MeshBasicMaterial());
        scene.add(quad);
        const materials = {};
        const materialFor = (id) => {
            if (!materials[id]) {
                materials[id] = new THREE.ShaderMaterial({
                    uniforms, vertexShader: presets.VERTEX_SHADER, fragmentShader: id === '_display' ? presets.DISPLAY_SHADER : presets.PRESETS[id].fragment,
                    depthTest: false, depthWrite: false,
                });
            }
            return materials[id];
        };
        let targets = null;
        let readIndex = 0;
        const makeTargets = (width, height) => {
            targets?.forEach((target) => target.dispose());
            targets = [0, 1].map(() => {
                const target = new THREE.WebGLRenderTarget(width, height, { type: THREE.HalfFloatType, depthBuffer: false });
                target.texture.wrapS = THREE.MirroredRepeatWrapping;
                target.texture.wrapT = THREE.MirroredRepeatWrapping;
                target.texture.minFilter = THREE.LinearFilter;
                target.texture.magFilter = THREE.LinearFilter;
                return target;
            });
            clearTargets();
        };
        const clearTargets = () => {
            targets?.forEach((target) => { renderer.setRenderTarget(target); renderer.setClearColor(0x000000, 1); renderer.clear(); });
            renderer.setRenderTarget(null);
        };
        const resize = () => {
            const width = Math.max(160, Math.round(main.clientWidth * RENDER_SCALE));
            const height = Math.max(90, Math.round(main.clientHeight * RENDER_SCALE));
            renderer.setSize(width, height, false);
            uniforms.uRes.value.set(width, height);
            makeTargets(width, height);
        };
        resize();
        new ResizeObserver(resize).observe(main);

        function upload(texture, data) {
            texture.image.data.set(data);
            texture.needsUpdate = true;
        }

        function draw(id, seconds) {
            uniforms.uTime.value = seconds;
            uniforms.uBass.value = audio.bass; uniforms.uMid.value = audio.mid; uniforms.uTreble.value = audio.treble;
            uniforms.uLevel.value = audio.level; uniforms.uBeat.value = audio.beat;
            upload(textures.spec, audio.spec); upload(textures.peak, audio.peak); upload(textures.wave, audio.wave);
            const preset = presets.PRESETS[id];
            if (!preset) return;
            if (!preset.feedback) {
                quad.material = materialFor(id);
                renderer.setRenderTarget(null);
                renderer.render(scene, camera);
                return;
            }
            const read = targets[readIndex];
            const write = targets[1 - readIndex];
            uniforms.uPrev.value = read.texture;
            quad.material = materialFor(id);
            renderer.setRenderTarget(write);
            renderer.render(scene, camera);
            readIndex = 1 - readIndex;
            uniforms.uPrev.value = write.texture;
            quad.material = materialFor('_display');
            renderer.setRenderTarget(null);
            renderer.render(scene, camera);
        }
        return { draw, clear: clearTargets, renderer };
    }

    function frame(timestamp) {
        if (!running) return;
        const seconds = timestamp / 1000;
        const delta = Math.min(0.1, lastFrame ? seconds - lastFrame : 0.016);
        lastFrame = seconds;
        audio.update(seconds, delta);
        engine3d.draw(current, seconds);
        if (media.paused) {
            idleSince ||= timestamp;
            if (timestamp - idleSince > IDLE_STOP_MS) { running = false; return; }
        } else {
            idleSince = 0;
        }
        window.requestAnimationFrame(frame);
    }

    function start() {
        if (running || current === 'off' || !engine3d || document.hidden) return;
        running = true;
        idleSince = 0;
        lastFrame = 0;
        window.requestAnimationFrame(frame);
    }

    async function apply(id, { fade = true } = {}) {
        if (id === 'off') {
            running = false;
            current = 'off';
            if (canvas) { canvas.classList.remove('is-on'); }
            syncLabel(); syncNote();
            return;
        }
        const ready = await load();
        if (!ready) { current = 'off'; syncLabel(); syncNote(); return; }
        // Tapping the audio before it has loaded would silence a source that turns out not to allow it.
        if (!media.paused && media.readyState >= 2) await audio.ensure();
        const wasOn = canvas.classList.contains('is-on');
        if (fade && wasOn) {
            canvas.classList.remove('is-on');
            await new Promise((resolve) => window.setTimeout(resolve, FADE_MS));
        }
        current = id;
        ready.clear();
        document.body.classList.add('panplay-visual-on');
        canvas.classList.add('is-on');
        syncLabel(); syncNote();
        start();
    }

    // Tap the audio only once it is really playing: a source that refuses CORS fails before this
    // point and is then played normally, while a tapped-but-unreadable source would go silent.
    media.addEventListener('playing', async () => {
        if (current === 'off') return;
        await audio.ensure();
        syncNote();
        start();
    });
    media.addEventListener('play', start);
    media.addEventListener('seeked', start);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) start(); });

    picker?.addEventListener('change', () => {
        const next = presetIds.includes(picker.value) ? picker.value : 'off';
        const url = setUrl(next);
        // Cross-origin audio can only be analyzed when the page was loaded with the visualization on
        // (index.php then marks the element for CORS). Turning it on from "off" therefore reloads once.
        const source = media.currentSrc || media.src || '';
        const crossSource = source !== '' && !source.startsWith(window.location.origin) && !source.startsWith('blob:');
        if (current === 'off' && settings.visual === 'off' && crossSource) {
            window.location.assign(url);
            return;
        }
        apply(next);
    });

    syncLabel();
    if (current !== 'off') apply(current, { fade: false });
}
