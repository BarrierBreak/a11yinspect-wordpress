(function ($) {
    'use strict';
    const a11yinspectData = {
        restUrl: '/wp-json/a11yinspect/v1/'
    };
    const scanFullSiteBtn = document.getElementById('scan-btn');
    if(scanFullSiteBtn){
        scanFullSiteBtn.addEventListener('click', () => {
        console.log("button clicked");
        fetch(window.location.origin + '/wordpress/wp-json/a11yinspect/v1/scan', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                message: "User clicked button",
                url: window.location.href
            })
        })
            .then(res => res.json())
            .then(res => {
                renderA11yTable(res.data.issues);
            });
    });
    }

    function getSeverityColor(severity) {
        switch (severity) {
            case 'critical': return 'red';
            case 'warning': return 'orange';
            case 'notice': return 'blue';
            default: return 'black';
        }
    }

    function escapeHtml(text) {
        const div = document.createElement("div");
        div.innerText = text;
        return div.innerHTML;
    }

    function renderA11yTable(issues) {
        const container = document.getElementById('a11y-table-container');
        if (!issues || issues.length === 0) {
            container.innerHTML = "<p>No issues found ✅</p>";
            return;
        }
        let html = `
            <table border="1" cellpadding="10" cellspacing="0" style="border-collapse: collapse; width: 100%;">
                <thead>
                    <tr>
                        <th>Rule</th>
                        <th>WCAG</th>
                        <th>Level</th>
                        <th>Severity</th>
                        <th>Element</th>
                        <th>Message</th>
                        <th>Recommendation</th>
                    </tr>
                </thead>
                <tbody>
        `;

        Object.values(issues).forEach(issue => {
            html += `
                <tr>
                    <td>${issue.rule_id}</td>
                    <td>${issue.wcag_ref}</td>
                    <td>${issue.wcag_level}</td>
                    <td>
                    <span style="font-weight: bold; display: inline-block; padding: 2px 10px; border-radius: 2px; color: white; background-color:${getSeverityColor(issue.severity)}">${issue.severity}</span>
                    </td>
                    <td><code>${escapeHtml(issue.element)}</code></td>
                    <td>${escapeHtml(issue.message)}</td>
                    <td>${escapeHtml(issue.recommendation)}</td>
                </tr>
            `;
        });

        html += `</tbody></table>`;
        if(container){
            container.innerHTML = html;
        }
    }
    /* const scanSinglePageBtn = document.getElementById('scan-single-page');
    if (scanSinglePageBtn) {
        scanSinglePageBtn.addEventListener('click', (e) => {
            const url = e.target.dataset.url;
            console.log(url);
            const win = window.open(url + "?a11y_scan=1");
            win.onload = () => {
                win.postMessage({ type: "RUN_AUDIT" }, "*");
            };
        })
    } */
})(jQuery);
