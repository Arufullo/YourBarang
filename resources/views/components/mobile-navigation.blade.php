@php
    $section = match (true) {
        request()->routeIs('reports.found') || (request()->routeIs('reports.show') && request()->query('asal') === 'ketemu') => 'found',
        request()->routeIs('reports.create', 'reports.edit') => 'create',
        request()->routeIs('dashboard', 'messages.*', 'reports.messages', 'claims.*')
            || (request()->routeIs('reports.show') && request()->query('asal') === 'saran') => 'activity',
        request()->routeIs('login', 'register', 'profile.*', 'admin.*') => 'profile',
        default => 'explore',
    };
    $tabs = [
        ['explore', 'search', 'Jelajah', 'reports.index'],
        ['found', 'found', 'Ketemu', 'reports.found'],
        ['create', 'plus', 'Lapor', 'reports.create'],
        ['activity', 'activity', 'Aktivitas', 'dashboard'],
        ['profile', 'profile', auth()->check() ? 'Profil' : 'Masuk', auth()->check() ? 'profile.show' : 'login'],
    ];
@endphp

<nav class="mobile-tabs" aria-label="Navigasi bawah" data-mobile-tabs
    style="--tab-index: {{ array_search($section, array_column($tabs, 0), true) }}">
    <span class="mobile-tab-lens" aria-hidden="true"></span>
    @foreach ($tabs as [$key, $icon, $label, $route])
        <a href="{{ route($route) }}" data-tab="{{ $key }}" @if ($section === $key) aria-current="page" @endif>
            <span class="mobile-tab-symbol"><x-interface-icon :name="$icon" /></span>
            <span>{{ $label }}</span>
        </a>
    @endforeach
</nav>
