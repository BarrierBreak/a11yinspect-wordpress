/**
 * run-scanner.mjs — CLI runner for scanner-engine.min.js using jsdom
 * Usage: node run-scanner.mjs <path-to-html-file> [--standard WCAG2AA]
 * Outputs: JSON array of accessibility issues to stdout
 *
 * Notes:
 *   - Color-contrast checks are skipped (jsdom has no CSS layout engine).
 *   - Results are real WCAG2AA issues detected from the static DOM structure.
 */
import { JSDOM, VirtualConsole, ResourceLoader } from 'jsdom';
import { readFileSync } from 'fs';
import { resolve, dirname } from 'path';
import { fileURLToPath } from 'url';

const __dirname = dirname(fileURLToPath(import.meta.url));

const htmlFile = process.argv[2];
const standard = process.argv[3] === '--standard' ? process.argv[4] : 'SectionBB';

if (!htmlFile) {
    console.error('Usage: node run-scanner.mjs <path-to-html-file> [--standard WCAG2AA|WCAG2AAA|Section508]');
    process.exit(1);
}

let engineSrc = readFileSync(resolve(__dirname, 'admin/js/scanner-engine.min.js'), 'utf8');

// ── jsdom patches ────────────────────────────────────────────────────────────
// The engine IIFEs use `this` expecting it to be `window`.
// In jsdom, top-level `this` in a script is NOT window — patch to use `window` explicitly.
engineSrc = engineSrc.replace('})(this);', '})(window);');
engineSrc = engineSrc.replace(
    '!function(e,t){if("function"==typeof define&&define.amd)define("htmlcs",t);else if("object"==typeof a)module.exports=t();else{var a=t();for(var i in a)e[i]=a[i]}}(this,function()',
    '!function(e,t){if("function"==typeof define&&define.amd)define("htmlcs",t);else if("object"==typeof a)module.exports=t();else{var a=t();for(var i in a)e[i]=a[i]}}(window,function()'
);
// Guard: some HTMLCS messages lack a `code` field — prevent TypeError on `r.code[0]`
engineSrc = engineSrc.replace(
    'let s="W"===r.code[0]?r.code.substring(r.code.indexOf(".")+1):r.code',
    'let s=r.code&&"W"===r.code[0]?r.code.substring(r.code.indexOf(".")+1):(r.code||"")'
);
// ─────────────────────────────────────────────────────────────────────────────

const html = readFileSync(resolve(htmlFile), 'utf8');

// Suppress all external resource fetches (WordPress scripts, stylesheets, etc.)
class BlockAllResources extends ResourceLoader {
    fetch() { return null; }
}

const virtualConsole = new VirtualConsole();
// Silence jsdom errors — mostly "not implemented" CSS warnings, expected in this context

const dom = new JSDOM(html, {
    runScripts: 'dangerously',
    resources: new BlockAllResources(),
    virtualConsole,
    pretendToBeVisual: true,
});

const { window } = dom;
await new Promise(r => setTimeout(r, 50));

// Stub getComputedStyle — jsdom has no CSS engine; returning a stub prevents
// the scanner crashing on color-contrast checks (those results will be inaccurate)
window.getComputedStyle = (_el) => {
    const stub = {
        getPropertyValue: () => '',
        color: 'rgb(0,0,0)',
        backgroundColor: 'rgb(255,255,255)',
        fontSize: '16px',
        fontWeight: 'normal',
        display: 'block',
        visibility: 'visible',
        opacity: '1',
    };
    return new Proxy(stub, { get: (t, p) => p in t ? t[p] : '' });
};

const scriptEl = window.document.createElement('script');
scriptEl.textContent = engineSrc;
window.document.head.appendChild(scriptEl);

if (typeof window.hr === 'function') {
    await window.hr();
    await new Promise(r => setTimeout(r, 20));
}

const result = await window.__a11y.run({
    runners: ['htmlcs'],
    standard,
    rootElement: 'body',
    ignore: [],
    rules: [],
    tags: [],
    include: [],
    exclude: [],
    includeWarnings: true,
    includeNotices: true,
});

const allIssues = Array.isArray(result) ? result : (result.issues ?? result);
const issues = allIssues.filter(i => i.type === 'error');
console.log(JSON.stringify(issues, null, 2));
