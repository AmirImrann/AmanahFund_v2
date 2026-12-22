{{-- Dark mode. Put <x-dark-mode /> just before </head> on every page. --}}
<script>
    // Runs before the page shows, so there is no white flash.
    try {
        document.documentElement.classList.toggle('dark', localStorage.getItem('theme') === 'dark');
    } catch (e) {}
</script>
<link rel="stylesheet" href="{{ asset('css/dark.css') }}?v={{ @filemtime(public_path('css/dark.css')) }}">
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const page = document.documentElement;
        const button = document.createElement('button');

        function update() {
            const isDark = page.classList.contains('dark');
            button.textContent = isDark ? '☀️' : '🌙';
            button.title = isDark ? 'Switch to light mode' : 'Switch to dark mode';
            button.setAttribute('aria-label', button.title);
        }

        button.type = 'button';
        button.className = 'theme-toggle';
        button.addEventListener('click', function () {
            const isDark = page.classList.toggle('dark');
            try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (e) {}
            update();
        });

        update();
        document.body.appendChild(button);
    });
</script>