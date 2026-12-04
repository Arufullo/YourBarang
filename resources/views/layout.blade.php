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
    @stack('scripts')
</head>
<body>
    <a class="skip-link" href="#main">Lewati ke konten</a>
    <header class="app-header">
        <nav class="container-fluid page-container header-inner" aria-label="Navigasi utama">
            <a class="brand" href="{{ route('reports.index') }}">YourBarang</a>
            <div class="header-actions">
                <a href="{{ route('reports.found') }}" @if (request()->routeIs('reports.found')) aria-current="page" @endif>Barang Ketemu</a>
                @auth
                    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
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
        @if ($errors->getBag('default')->any())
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
</body>
</html>
