/**
 * run-scanner.js
 * Usage: node run-scanner.js <path-to-html-file>
 * Outputs: JSON array of accessibility issues to stdout
 */
const { JSDOM, VirtualConsole } = require('jsdom');
const fs = require('fs');
const path = require('path');

const htmlFile = process.argv[2];
if (!htmlFile) {
    console.error('Usage: node run-scanner.js <path-to-html-file>');
    process.exit(1);
}

const html = fs.readFileSync(path.resolve(htmlFile), 'utf8');
const engineSrc = fs.readFileSync(
    path.resolve(__dirname, 'admin/js/scanner-engine.min.js'),
    'utf8'
);

const virtualConsole = new VirtualConsole();
// Uncomment to see scanner internal logs:
// virtualConsole.sendTo(console);

const dom = new JSDOM(html, {
    runScripts: 'dangerously',
    resources: 'usable',
    virtualConsole,
    pretendToBeVisual: true, // enables getBoundingClientRect stubs
});

const { window } = dom;

// Wait for the DOM to be ready, then inject the scanner engine and run
window.addEventListener('load', async () => {
    try {
        // Inject the scanner engine into the jsdom window
        const scriptEl = window.document.createElement('script');
        scriptEl.textContent = engineSrc;
        window.document.head.appendChild(scriptEl);

        if (!window.__a11y) {
            throw new Error('window.__a11y not found after injecting scanner engine');
        }

        const result = await window.__a11y.run({
            runners: ['htmlcs'],
            standard: 'WCAG2AA',
            rootElement: 'body',
            ignore: [],
            rules: [],
            tags: [],
            include: [],
            exclude: [],
            includeWarnings: true,
            includeNotices: true,
        });

        // Normalise output — result may be { issues: [...] } or an array directly
        const issues = Array.isArray(result) ? result : (result.issues ?? result);
        console.log(JSON.stringify(issues, null, 2));
    } catch (err) {
        console.error('Scanner error:', err.message);
        process.exit(1);
    }
});
