<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Documentation</title>
    <script src="https://cdn.jsdelivr.net/npm/@scalar/api-reference"></script>
    <style>
        html,
        body {
            margin: 0;
            padding: 0;
            height: 100%;
            background: #0f111a;
        }
    </style>
</head>

<body>
    <div id="api-reference" style="height: 100vh;"></div>

    <script>
        // Robust loader for ScalarApiReference:
        // - Shows a loading indicator
        // - Attempts to load script from jsdelivr, then unpkg as fallback
        // - Fetches the generated OpenAPI JSON and instantiates the viewer with the spec
        // - If anything fails, prints a helpful error to the page and console

        const root = document.getElementById('api-reference');
        root.innerHTML =
            '<div style="color:#cfe;padding:20px;font-family:system-ui, -apple-system, Roboto, sans-serif">Memuat dokumentasi API…</div>';

        function loadScript(url) {
            return new Promise((resolve, reject) => {
                const s = document.createElement('script');
                s.src = url;
                s.async = true;
                s.onload = () => resolve(url);
                s.onerror = () => reject(new Error('Gagal memuat script: ' + url));
                document.head.appendChild(s);
            });
        }

        (async function() {
                    try {
                        // Try primary CDN first (jsdelivr)
                        if (typeof window.ScalarApiReference === 'undefined') {
                            try {
                                await loadScript('https://cdn.jsdelivr.net/npm/@scalar/api-reference');
                            } catch (err) {
                                // fallback to unpkg
                                console.warn('jsdelivr load failed, trying unpkg', err);
                                await loadScript('https://unpkg.com/@scalar/api-reference@latest');
                            }
                        }

                        if (typeof window.ScalarApiReference === 'undefined') {
                            throw new Error(
                                'ScalarApiReference tidak tersedia setelah mencoba CDN. Cek koneksi atau versi CDN.');
                        }

                        // Fetch the generated OpenAPI JSON from our app route
                        const resp = await fetch('/api-docs/openapi.json', {
                            cache: 'no-store'
                        });
                        if (!resp.ok) throw new Error('Gagal mengambil OpenAPI JSON: HTTP ' + resp.status);
                        const spec = await resp.json();

                        // Clear loading text then instantiate the viewer.
                        root.innerHTML = '';

                        // Prefer passing specUrl so Scalar can fetch and parse the OpenAPI fully
                        // (this tends to produce the full tag/operation list reliably).
                        try {
                            // Use absolute URL to avoid any relative-path issues when Scalar
                            <
                            !--Replace Scalar viewer with Swagger UI
                            for more reliable rendering-- >
                            <
                            link rel = "stylesheet"
                            href = "https://unpkg.com/swagger-ui-dist/swagger-ui.css" / >
                                <
                                script src = "https://unpkg.com/swagger-ui-dist/swagger-ui-bundle.js" >
    </script>
    <script src="https://unpkg.com/swagger-ui-dist/swagger-ui-standalone-preset.js"></script>

    <script>
        (function() {
            const root = document.getElementById('api-reference');
            root.innerHTML =
                '<div style="color:#cfe;padding:20px;font-family:system-ui, -apple-system, Roboto, sans-serif">Memuat dokumentasi API…</div>';

            try {
                const specUrl = window.location.origin + '/api-docs/openapi.json';

                // Instantiate Swagger UI which reliably renders OpenAPI 3 specs
                const ui = SwaggerUIBundle({
                    url: specUrl,
                    dom_id: '#api-reference',
                    presets: [
                        SwaggerUIBundle.presets.apis,
                        SwaggerUIStandalonePreset
                    ],
                    layout: 'BaseLayout',
                    deepLinking: true,
                    tryItOutEnabled: true
                });

                // Replace loading text when ready
                ui.initOAuth && ui.initOAuth();
            } catch (err) {
                root.innerHTML =
                    '<pre style="color:#f88;padding:20px;white-space:pre-wrap">Error memuat Swagger UI:\n' + (err && err
                        .message ? err.message : String(err)) + '</pre>';
                console.error('Error initializing Swagger UI:', err);
            }
        })();
    </script>
