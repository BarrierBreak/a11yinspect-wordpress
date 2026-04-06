(function () {
    function createIframe(url) {
        return new Promise((resolve) => {
            const iframe = document.createElement("iframe");
            iframe.style.position = "fixed";
            iframe.style.left = "-9999px";
            iframe.style.width = "1200px";
            iframe.style.height = "800px";
            iframe.sandbox = "allow-scripts allow-same-origin";
            iframe.src = url;
            iframe.onload = () => resolve(iframe);
            document.body.appendChild(iframe);
        });
    }

    async function injectScanner(iframe) {
        const doc = iframe.contentDocument;
        if (!doc || !doc.body) {
            throw new Error("Iframe document not accessible");
        }

        const scriptUrl =
            window.location.origin +
            "/wordpress/wp-content/plugins/a11y-inspect/admin/js/scanner-engine.min.js";

        await new Promise((resolve, reject) => {
            const script = doc.createElement("script");
            script.src = scriptUrl;
            script.onload = () => {
                console.log("✅ Scanner script loaded");
                resolve();
            };
            script.onerror = () => reject("❌ Failed to load scanner script");
            doc.body.appendChild(script);
        });
    }

    function waitForA11y(win, timeout = 7000) {
        return new Promise((resolve, reject) => {
            const start = Date.now();

            const interval = setInterval(() => {
                const hasHTMLCS = !!win.HTMLCS;
                const hasWCAG = !!win.HTMLCS_WCAG2AA;
                const hasA11y = !!win.__a11y;

                if (hasHTMLCS && hasWCAG && hasA11y) {
                    clearInterval(interval);
                    console.log("✅ All required globals are ready");

                    resolve(win.__a11y);
                } else if (Date.now() - start > timeout) {
                    clearInterval(interval);

                    reject(
                        new Error(
                            `Timeout:
                            HTMLCS: ${hasHTMLCS}
                            WCAG: ${hasWCAG}
                            a11y: ${hasA11y}`
                        )
                    );
                }
            }, 100);
        });
    }

    async function runAudit(iframe) {
        const win = iframe.contentWindow;

        if (!win) {
            throw new Error("iframe contentWindow is not accessible");
        }

        console.log(win.hr);
        if (typeof win.hr === "function") {
            await win.hr();
        }

        const a11y = await waitForA11y(win);

        console.log("HTMLCS:", !!win.HTMLCS);
        console.log("WCAG:", !!win.HTMLCS_WCAG2AA);
        console.log("a11y:", !!win.__a11y);
        console.log("a11y run exists:", typeof a11y.run);

        const options = {
            runners: ["htmlcs"],
            standard: "WCAG2AA",
            rootElement: 'body',
            ignore: [],
            rules: [],
            tags: [],
            include: [],
            exclude: [],
            includeWarnings: true,
            includeNotices: true,
        };

        console.log("OPTIONS:", options);
        const result = await win.__a11y.run({
            runners: ["htmlcs"],
            standard: "WCAG2AA",
            rootElement: 'body',
            ignore: [],
            rules: [],
            tags: [],
            include: [],
            exclude: [],
            includeWarnings: true,
            includeNotices: true,
        });

        return result;
    }

    document.addEventListener("DOMContentLoaded", () => {
        console.log("script loaded");
        const btn = document.getElementById("scan-single-page");
        const resultBox = document.getElementById("a11y-result");
        if (!btn) return;

        btn.addEventListener("click", async () => {
            const url = btn.getAttribute("data-url");
            resultBox.innerHTML = "Scanning...";
            try {
                const iframe = await createIframe(url);
                await injectScanner(iframe);
                console.log(iframe);
                const result = await runAudit(iframe);
                resultBox.innerHTML = `
          <strong>Issues:</strong> ${result.issues?.length || 0}
        `;
                console.log("FULL RESULT:", result);
                iframe.remove();
            } catch (e) {
                console.error("ERROR:", e);
                console.error("STACK:", e.stack);
                if (resultBox) resultBox.innerHTML = `Scan failed: ${e.message || e}`;
            }
        });
    });
})();
