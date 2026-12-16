<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body>
    @include('partials.navbar')

    <main class="app-content">
        @include('partials.flash')
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

        // Rows marked data-href open their detail page (links and buttons inside keep their own action)
        document.addEventListener('click', (event) => {
            const row = event.target.closest('tr[data-href]');
            if (row && !event.target.closest('a, button, input, form')) {
                window.location = row.dataset.href;
            }
        });

        // "/" jumps to the quick search (unless already typing somewhere)
        document.addEventListener('keydown', (event) => {
            const search = document.querySelector('[data-quick-search]');
            if (event.key === '/' && search && search.offsetParent !== null && !event.target.closest('input, textarea, select, [contenteditable]')) {
                event.preventDefault();
                search.focus();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
