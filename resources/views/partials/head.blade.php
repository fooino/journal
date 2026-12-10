<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="theme-color" content="#08080a" />
<meta name="color-scheme" content="dark" />

<title>{{ filled($title ?? null) ? $title.' · '.config('app.name', 'Journal') : config('app.name', 'Journal') }}</title>

<link rel="icon" href="/favicon.svg" type="image/svg+xml" />
<link rel="apple-touch-icon" href="/apple-touch-icon.png" />

<script>
    (() => {
        try {
            const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
            document.documentElement.dataset.timezone = timezone;
            document.cookie = `journal_timezone=${encodeURIComponent(timezone)}; path=/; max-age=31536000; SameSite=Lax`;
        } catch {
            // The server will use its configured fallback when the browser can not resolve a timezone.
        }
    })();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
