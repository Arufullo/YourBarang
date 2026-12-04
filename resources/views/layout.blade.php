<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f5f6ef">
    <title>@yield('title') · YourBarang</title>
    <link rel="icon" href="{{ asset('assets/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/styles.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/yourbarang.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/interface.css') }}">
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <header class="app-header">
        <nav class="container-fluid page-container header-inner" aria-label="Navigasi utama">
            <a class="brand" href="{{ route('reports.index') }}">
                <span class="brand-mark"><x-interface-icon name="mark" /></span>
                YourBarang
            </a>
            <div class="desktop-destinations">
                <a href="{{ route('reports.index') }}" @if (request()->routeIs('reports.index', 'reports.dashboard.*')) aria-current="page" @endif>Jelajah</a>
                <a href="{{ route('reports.found') }}" @if (request()->routeIs('reports.found')) aria-current="page" @endif>Barang Ketemu</a>
                @auth
                    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard', 'claims.show', 'messages.*', 'reports.messages')) aria-current="page" @endif>Aktivitas Saya</a>
                @endauth
            </div>
            <div class="header-actions">
                @auth
                    <a class="desktop-account" href="{{ route('profile.show') }}" @if (request()->routeIs('profile.*', 'admin.*')) aria-current="page" @endif>Profil</a>
                    @php($notificationCount = $unreadNotificationsCount ?? auth()->user()->unreadNotifications()->count())
                    <div class="header-activity">
                        <a class="icon-button header-bell" href="{{ route('dashboard').'#notifications' }}"
                           data-notification-bell="{{ route('notifications.unreadCount') }}"
                           aria-label="{{ $notificationCount ? "Notifikasi, $notificationCount belum dibaca" : 'Notifikasi' }}"
                           title="Notifikasi">
                            <x-interface-icon name="bell" />
                            <span class="header-bell-badge" data-notification-indicator aria-hidden="true" @if (! $notificationCount) hidden @endif></span>
                        </a>
                        <span class="visually-hidden" role="status" data-notification-announcement></span>
                    </div>
                @else
                    <a class="desktop-account" href="{{ route('login') }}" @if (request()->routeIs('login', 'register')) aria-current="page" @endif>Masuk</a>
                @endauth
                <a class="btn btn-primary desktop-create" href="{{ route('reports.create') }}"><x-interface-icon name="plus" /> Buat Laporan</a>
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
    @include('components.mobile-navigation')
    <script src="{{ asset('assets/interface.js') }}" defer></script>
    @auth
        <script src="{{ asset('assets/live-chat.js') }}" defer></script>
    @endauth
    @stack('scripts')
</body>
</html>
