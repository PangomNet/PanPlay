# three.js (vendored)

- Package: `three` 0.187.0 from the npm registry (tarball sha1 `face29ee2de9bcc31a1b573a76f224e35e0b2894`)
- Files: `build/three.core.js`, `build/three.module.js` (unmodified, ES modules), `LICENSE` (MIT)
- Used by: `rscs/javascript/panplay-visuals.js` (audio visualizations). Loaded lazily, only when a visualization is switched on; no network access to a CDN.
- Not minified: a tree-shaken/minified bundle is a possible later size optimization (~2.1 MB unminified, roughly 0.5 MB transferred with gzip).
