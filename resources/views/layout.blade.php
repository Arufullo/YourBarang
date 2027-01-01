<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#a52a3a">
    <title>@yield('title') · YourBarang</title>
    <link rel="icon" href="{{ asset('assets/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/styles.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/yourbarang.css') }}">
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <header class="app-header">
        <nav class="container-fluid page-container header-inner" aria-label="Navigasi utama">
            <a class="brand" href="{{ route('reports.index') }}">YourBarang</a>
            <div class="header-actions">
                @auth
                    @php($notificationCount = $unreadNotificationsCount ?? auth()->user()->unreadNotifications()->count())
                    <details class="header-notifications" data-header-disclosure data-notification-panel="{{ route('notifications.preview') }}">
                        <summary class="icon-button header-bell"
                                 data-notification-bell="{{ route('notifications.unreadCount') }}"
                                 aria-label="{{ $notificationCount ? "Notifikasi, $notificationCount belum dibaca" : 'Notifikasi' }}"
                                 title="Notifikasi">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/></svg>
                            <span class="header-bell-badge" data-notification-indicator aria-hidden="true" @if (! $notificationCount) hidden @endif></span>
                        </summary>
                        <section class="notification-panel" aria-labelledby="notification-panel-title">
                            <h2 id="notification-panel-title" tabindex="-1">Notifikasi</h2>
                            <p class="notification-panel-status" data-notification-status role="status"></p>
                            <div class="notification-panel-content" data-notification-content></div>
                            <div class="notification-panel-footer">
                                <a class="notification-panel-all" href="{{ route('dashboard').'#notifications' }}">Lihat semua notifikasi</a>
                                <form class="notification-panel-read-all" method="post" action="{{ route('notifications.readAll') }}" data-notification-read-all @if (! $notificationCount) hidden @endif>
                                    @csrf
                                    <button class="notification-panel-link" type="submit">Tandai semua dibaca</button>
                                </form>
                            </div>
                        </section>
                    </details>
                    <span class="visually-hidden" role="status" data-notification-announcement></span>
                    <details class="header-profile" id="header-profile" data-header-disclosure>
                        <summary aria-label="Menu akun">
                            <span class="profile-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <svg class="icon profile-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div class="profile-dropdown">
                            <div class="profile-dropdown-brand">
                                <img src="{{ asset('assets/favicon.svg') }}" width="24" height="24" alt="">
                                YourBarang
                            </div>
                            <a href="{{ route('profile.show') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 20v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2H5Z"/></svg>
                                Profil
                            </a>
                            <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6m-6 4h6m-6 4h4"/></svg>
                                Aktivitas Saya
                            </a>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit">
                                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5m5-13 5 5-5 5m-6-5h11"/></svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>
        </nav>
    </header>
    <main class="container-fluid page-container" id="main" tabindex="-1">
        @if (session('notice'))
            <p class="alert alert-success" role="status">{{ session('notice') }}</p>
        @endif
        @if ($errors->getBag('default')->any() && ! request()->routeIs('login', 'register'))
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->getBag('default')->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
    @unless (request()->routeIs('login', 'register'))
        <footer class="site-footer">
            <div class="page-container">
                <div class="footer-grid">
                    <div class="footer-brand-col">
                        <a class="footer-brand" href="{{ route('reports.index') }}">YourBarang</a>
                        <p class="footer-desc">Forum barang hilang dan temuan warga kampus Telkom University.</p>
                    </div>
                    <nav class="footer-col" aria-label="Navigasi footer">
                        <h2 class="footer-heading">Navigasi</h2>
                        <ul class="footer-links">
                            <li><a href="{{ route('reports.index') }}">Beranda</a></li>
                            <li><a href="{{ route('reports.found') }}">Barang Ketemu</a></li>
                            <li><a href="{{ route('reports.create') }}">Buat Laporan</a></li>
                            @auth
                                <li><a href="{{ route('dashboard') }}">Aktivitas Saya</a></li>
                            @else
                                <li><a href="{{ route('login') }}">Masuk</a></li>
                            @endauth
                        </ul>
                    </nav>
                    <div class="footer-col">
                        <h2 class="footer-heading">Info Kampus</h2>
                        <p class="footer-note">Telkom University, Dayeuhkolot, Bandung.</p>
                        <p class="footer-note">Periksa bukti kepemilikan secara privat dan lakukan serah terima di area kampus.</p>
                    </div>
                </div>
                <div class="footer-bottom">
                    <span>&copy; 2026 YourBarang &middot; Kelompok 03 IT-48-02</span>
                    <span>Pemrograman Web</span>
                </div>
            </div>
        </footer>
    @endunless
    @auth
        <script src="{{ asset('assets/live-chat.js') }}" defer></script>
        <script>
            document.querySelectorAll('[data-header-disclosure]').forEach((disclosure) => {
                const closeOutside = (event) => {
                    if (disclosure.open && !disclosure.contains(event.target)) disclosure.open = false;
                };
                document.addEventListener('click', closeOutside);
                document.addEventListener('focusin', closeOutside);
                disclosure.addEventListener('keydown', (event) => {
                    if (event.key !== 'Escape' || !disclosure.open) return;
                    event.preventDefault();
                    disclosure.open = false;
                    disclosure.querySelector('summary').focus();
                });
            });
        </script>
    @endauth
    @stack('scripts')
</body>
</html>