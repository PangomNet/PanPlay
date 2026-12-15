// Visualization presets: original reinterpretations in the spirit of the classic desktop-player
// and demoscene visualizers of the late 1990s and early 2000s (swirling ink, radial bars,
// spectrum bars with an oscilloscope, soft glowing orbs, a warping feedback "ghost" and a tunnel
// "boom"). All are fragment shaders drawn on one
// full-screen quad with three.js; "feedback" presets keep the previous frame and warp it.
//
// Uniforms every preset can read:
//   uTime (s), uRes (px), uBass / uMid / uTreble / uLevel (0..1), uBeat (1 on a beat, then decays),
//   uSpec (256 spectrum values, low -> high), uPeak (slowly falling peaks), uWave (256 samples, 0.5 = silence),
//   uPrev (previous frame, feedback presets only).

export const VERTEX_SHADER = /* glsl */ `
varying vec2 vUv;
void main() {
    vUv = uv;
    gl_Position = vec4(position.xy, 0.0, 1.0);
}`;

const HEADER = /* glsl */ `
precision highp float;
varying vec2 vUv;
uniform float uTime;
uniform vec2 uRes;
uniform float uBass;
uniform float uMid;
uniform float uTreble;
uniform float uLevel;
uniform float uBeat;
uniform sampler2D uSpec;
uniform sampler2D uPeak;
uniform sampler2D uWave;
uniform sampler2D uPrev;

float spec(float x) { return texture2D(uSpec, vec2(clamp(x, 0.0, 1.0), 0.5)).r; }
float peak(float x) { return texture2D(uPeak, vec2(clamp(x, 0.0, 1.0), 0.5)).r; }
float wave(float x) { return texture2D(uWave, vec2(clamp(x, 0.0, 1.0), 0.5)).r; }
vec3 pal(float t) { return 0.5 + 0.5 * cos(6.28318 * (t + vec3(0.0, 0.33, 0.67))); }
mat2 rot(float a) { float c = cos(a); float s = sin(a); return mat2(c, -s, s, c); }
// 0..1 mirrored around the circle, so a spectrum wraps without a seam
float mirrorAngle(float a, float turns) { return abs(fract(a / 6.28318 * turns + 0.5) - 0.5) * 2.0; }
`;

// --- Alchemy: ink-like swirling veins of color -------------------------------------------------
const ALCHEMY = /* glsl */ `
void main() {
    vec2 p = (vUv - 0.5) * vec2(uRes.x / uRes.y, 1.0) * 2.2;
    float t = uTime * 0.18;
    float energy = uBass * 1.6 + uLevel;
    for (int i = 0; i < 5; i++) {
        float fi = float(i);
        p += 0.55 * vec2(sin(p.y * 1.7 + t * (1.0 + fi * 0.3) + fi + uMid * 2.0),
                         cos(p.x * 1.6 - t * (1.2 + fi * 0.2) - fi));
        p = rot(0.4 + uTreble * 0.8) * p;
    }
    float r = length(p);
    float v = sin(r * 3.0 - uTime * 0.6 + energy * 2.0) * 0.5 + 0.5;
    float veins = smoothstep(0.0, 0.09, abs(sin(p.x * 2.2 + p.y * 1.4 + t * 3.0)));
    vec3 col = pal(v * 0.6 + uTime * 0.03 + uBeat * 0.1) * (0.35 + 0.9 * v);
    col *= 0.55 + 0.45 * veins;
    col += pal(uTime * 0.05 + 0.5) * uBeat * 0.25;
    col *= 0.55 + uLevel * 1.1;
    gl_FragColor = vec4(col, 1.0);
}`;

// --- Battery: a pulsing cell with radial spectrum bars -----------------------------------------
const BATTERY = /* glsl */ `
void main() {
    vec2 p = (vUv - 0.5) * vec2(uRes.x / uRes.y, 1.0) * 2.0;
    float r = length(p);
    float a = atan(p.y, p.x);
    float base = 0.26 + uBass * 0.14;
    float bars = 72.0;
    float slot = a / 6.28318 * bars;
    float cell = fract(slot);
    float idx = floor(slot) / bars;
    float level = spec(mirrorAngle(idx * 6.28318, 2.0) * 0.85);
    float len = base + 0.03 + level * 0.5;
    float bar = step(0.16, cell) * step(cell, 0.84) * step(base + 0.03, r) * step(r, len);
    vec3 col = bar * pal(idx + uTime * 0.05) * (1.0 + 0.6 * (1.0 - (r - base) / max(len - base, 0.01)));
    float disc = smoothstep(base, base - 0.03, r);
    col += disc * pal(uTime * 0.1 + 0.2) * (0.25 + uBeat * 0.75);
    col += smoothstep(0.016, 0.0, abs(r - (base + 0.015))) * vec3(0.7, 0.9, 1.0);
    float ripple = sin(r * 24.0 - uTime * 3.0 - uBass * 8.0) * 0.5 + 0.5;
    col += ripple * pal(r + uTime * 0.05) * 0.10 * (1.0 - r * 0.5);
    col += vec3(0.02, 0.04, 0.09) * (1.0 - r * 0.4);
    gl_FragColor = vec4(col, 1.0);
}`;

// --- Bars and Waves: spectrum bars with falling peak caps plus an oscilloscope line ----------
const BARS = /* glsl */ `
void main() {
    vec2 uv = vUv;
    float aspect = uRes.x / uRes.y;
    vec3 col = mix(vec3(0.01, 0.02, 0.08), vec3(0.03, 0.10, 0.22), uv.y);
    vec2 g = abs(fract(uv * vec2(aspect * 10.0, 10.0)) - 0.5);
    col += 0.025 * smoothstep(0.48, 0.5, max(g.x, g.y));

    float n = 48.0;
    float bi = floor(uv.x * n);
    float bx = fract(uv.x * n);
    float x = pow((bi + 0.5) / n, 1.2) * 0.9;
    float v = spec(x);
    float h = 0.03 + v * 0.55;
    float inBar = step(0.12, bx) * step(bx, 0.88);
    float bar = inBar * step(uv.y, h);
    vec3 bc = mix(vec3(0.1, 0.5, 1.0), vec3(1.0, 0.2, 0.5), clamp(uv.y / 0.6, 0.0, 1.0));
    col = mix(col, bc * (0.7 + 0.5 * (1.0 - uv.y / h)), bar);
    col = mix(col, vec3(1.0), inBar * step(abs(uv.y - (0.03 + peak(x) * 0.55)), 0.007));

    float w = (wave(uv.x) - 0.5) * 0.4 + 0.74;
    float d = abs(uv.y - w);
    col += vec3(0.4, 0.9, 1.0) * (smoothstep(0.012, 0.0, d) + 0.25 * smoothstep(0.09, 0.0, d) * (0.4 + uLevel));
    gl_FragColor = vec4(col, 1.0);
}`;

// --- Orbs: soft glowing orbs drifting through dark space ---------------------------------------
const ORBS = /* glsl */ `
float hash(vec2 p) { return fract(sin(dot(p, vec2(12.9898, 78.233))) * 43758.5453); }
void main() {
    vec2 p = (vUv - 0.5) * vec2(uRes.x / uRes.y, 1.0) * 2.0;
    float t = uTime * 0.2;
    vec3 col = vec3(0.02, 0.01, 0.05);
    for (int i = 0; i < 6; i++) {
        float fi = float(i);
        vec2 c = vec2(sin(t * (0.7 + fi * 0.23) + fi * 2.1), cos(t * (0.9 + fi * 0.17) + fi * 1.3)) * 0.75;
        float rad = 0.35 + spec(fi / 6.0) * 0.45 + uBass * 0.15 * mod(fi, 2.0);
        float m = smoothstep(rad, 0.0, length(p - c));
        col += pal(fi / 6.0 + t * 0.2 + uMid * 0.3) * m * m * 0.9;
    }
    float s = sin((p.x + p.y * 0.5) * 6.0 + t * 6.0 + uTreble * 10.0) * 0.5 + 0.5;
    col += 0.07 * s * s * uLevel;
    vec2 grid = (p + vec2(t * 0.3, 0.0)) * 7.0;
    vec2 cellId = floor(grid);
    float dust = step(0.97, hash(cellId)) * smoothstep(0.16, 0.0, length(fract(grid) - 0.5))
        * (0.4 + 0.6 * sin(uTime + hash(cellId + 3.0) * 6.28));
    col += vec3(0.8, 0.9, 1.0) * dust * 0.25 * (0.4 + uLevel);
    gl_FragColor = vec4(col, 1.0);
}`;

// --- Geist (ghost): the previous frame, rotated, zoomed, displaced and recolored, plus new curves ---
const GEIST = /* glsl */ `
void main() {
    float asp = uRes.x / uRes.y;
    vec2 p = vUv - 0.5;
    p.x *= asp;
    float r = length(p);
    float zoom = 0.986 - uBass * 0.018;
    vec2 q = rot(0.012 * sin(uTime * 0.31) + (uMid - 0.3) * 0.012) * p * zoom;
    q += 0.004 * vec2(sin(p.y * 9.0 + uTime), cos(p.x * 9.0 - uTime * 0.8));
    q.x /= asp;
    vec3 prev = texture2D(uPrev, q + 0.5).rgb * 0.95;
    prev = mix(prev, prev.gbr, 0.02 + uTreble * 0.05);

    vec2 pp = rot(uTime * 0.4) * p;
    float x01 = clamp(pp.x / asp * 0.9 + 0.5, 0.0, 1.0);
    float wv = (wave(x01) - 0.5) * 0.5;
    float line = smoothstep(0.012, 0.0, abs(pp.y - wv)) * step(abs(pp.x), 0.45 * asp);
    float petals = spec(mirrorAngle(atan(p.y, p.x), 3.0)) * 0.35;
    float ring = smoothstep(0.012, 0.0, abs(r - (0.18 + petals)));
    vec3 col = prev + pal(uTime * 0.07 + x01) * line * 1.6 + pal(uTime * 0.11 + r) * ring * (0.6 + uBeat);
    gl_FragColor = vec4(min(col, vec3(1.6)), 1.0);
}`;

// --- Boom: a zooming tunnel with a ring of spectrum light and beat rays ---------------------
const BOOM = /* glsl */ `
void main() {
    float asp = uRes.x / uRes.y;
    vec2 p = vUv - 0.5;
    p.x *= asp;
    float r = length(p);
    float a = atan(p.y, p.x);
    float swirl = 0.015 * sin(uTime * 0.5 + r * 6.0) + (uTreble - 0.2) * 0.02;
    vec2 q = rot(swirl) * p * (0.975 - uBass * 0.012);
    q.x /= asp;
    vec3 prev = texture2D(uPrev, q + 0.5).rgb * vec3(0.93, 0.945, 0.96);

    float k = mirrorAngle(a, 2.0);
    float ringRadius = 0.20 + spec(k * 0.9) * 0.26 + uBeat * 0.03;
    float ring = smoothstep(0.012, 0.0, abs(r - ringRadius));
    float rays = pow(max(0.0, sin(a * 12.0 + uTime)), 30.0) * uBeat * smoothstep(0.0, 0.3, r);
    vec3 col = prev + pal(uTime * 0.08 + k * 0.5) * ring * 1.8 + vec3(1.0) * rays * 0.8;
    col += pal(uTime * 0.05) * smoothstep(0.08, 0.0, r) * (0.1 + uBeat * 0.4);
    gl_FragColor = vec4(col, 1.0);
}`;

// Shown on screen for feedback presets: the stored frame with a little gain.
export const DISPLAY_SHADER = HEADER + /* glsl */ `
void main() { gl_FragColor = vec4(texture2D(uPrev, vUv).rgb * 0.95, 1.0); }`;

/** id -> { fragment, feedback }. The order here is the order of the cycle button. */
export const PRESETS = {
    alchemy: { fragment: HEADER + ALCHEMY, feedback: false },
    battery: { fragment: HEADER + BATTERY, feedback: false },
    bars: { fragment: HEADER + BARS, feedback: false },
    orbs: { fragment: HEADER + ORBS, feedback: false },
    geist: { fragment: HEADER + GEIST, feedback: true },
    boom: { fragment: HEADER + BOOM, feedback: true },
};

export const PRESET_IDS = Object.keys(PRESETS);
