{{-- Shared <head> content for every layout: meta, theme, fonts, Bootstrap, icons, our styles. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="color-scheme" content="light dark">
<title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>

{{-- Theme: runs before first paint so a dark-mode reload never flashes white.
     Saved choice wins; otherwise follow the operating system. --}}
<script>
    (function () {
        var root = document.documentElement;
        var apply = function (theme) {
            root.setAttribute('data-theme', theme);
            root.setAttribute('data-bs-theme', theme);
        };
        var saved = null;
        try { saved = localStorage.getItem('theme'); } catch (e) {}
        apply(saved === 'dark' || saved === 'light'
            ? saved
            : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));

        document.addEventListener('click', function (event) {
            var toggle = event.target.closest('[data-theme-toggle]');
            if (!toggle) { return; }
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            apply(next);
            try { localStorage.setItem('theme', next); } catch (e) {}
        });
    })();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
{{-- IBM Plex Sans is the only typeface; numbers use its tabular figures --}}
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="{{ asset('css/app.css') }}" rel="stylesheet">
