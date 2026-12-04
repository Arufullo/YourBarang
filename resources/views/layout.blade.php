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
                    <a href="{{ route('profile.show') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>Profil</a>
                    @php($notificationCount = $unreadNotificationsCount ?? auth()->user()->unreadNotifications()->count())
                    <div class="header-activity">
                        <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Aktivitas Saya</a>
                        <a class="icon-button header-bell" href="{{ route('dashboard').'#notifications' }}"
                           data-notification-bell="{{ route('notifications.unreadCount') }}"
                           aria-label="{{ $notificationCount ? "Notifikasi, $notificationCount belum dibaca" : 'Notifikasi' }}"
                           title="Notifikasi">
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9m-8 12a2 2 0 0 0 4 0"/></svg>
                            <span class="header-bell-badge" data-notification-indicator aria-hidden="true" @if (! $notificationCount) hidden @endif></span>
                        </a>
                        <span class="visually-hidden" role="status" data-notification-announcement></span>
                    </div>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                @endauth
                <a class="btn btn-primary" href="{{ route('reports.create') }}">Buat Laporan</a>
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
    <footer class="page-container app-footer">
        <span>YourBarang</span>
        <span>Forum barang hilang dan temuan kampus</span>
    </footer>
    @auth
        <script src="{{ asset('assets/live-chat.js') }}" defer></script>
    @endauth
    @stack('scripts')
</body>
</html>
