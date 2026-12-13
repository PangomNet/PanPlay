const entryUrl = new URL(import.meta.url);
const coreUrl = new URL('./panplay.js', entryUrl);
coreUrl.search = entryUrl.search;

const core = await import(coreUrl.href);
const extensionPath = core.config.extensionModule;

if (extensionPath) {
    const extensionUrl = new URL(extensionPath, document.baseURI);
    const extensionRoot = new URL('engine/extensions/', document.baseURI);
    if (extensionUrl.origin !== window.location.origin || !extensionUrl.href.startsWith(extensionRoot.href)) {
        throw new Error('PanPlay rejected an invalid extension client module.');
    }
    extensionUrl.search = entryUrl.search;
    const extension = await import(extensionUrl.href);
    if (typeof extension.init === 'function') {
        await extension.init(core);
    }
}

// The source chooser (laut.fm search, local file) is part of the page in every mode.
if (document.querySelector('[data-panplay-source-chooser]')) {
    const sourceUrl = new URL('./panplay-source.js', entryUrl);
    sourceUrl.search = entryUrl.search;
    const source = await import(sourceUrl.href);
    source.init(core);
}

// Ambient cover background and visualizations (three.js is only loaded once a visualization runs).
if (core.config.visuals) {
    const visualsUrl = new URL('./panplay-visuals.js', entryUrl);
    visualsUrl.search = entryUrl.search;
    const visuals = await import(visualsUrl.href);
    visuals.init(core);
}
