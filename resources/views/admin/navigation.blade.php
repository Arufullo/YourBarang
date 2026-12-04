<nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Panel admin">
    @foreach ([
        ['admin.reports.index', [], 'Barang Ketemu'],
        ['admin.completions.index', [], 'Verifikasi Selesai'],
        ['admin.disputes.index', [], 'Sengketa Klaim'],
        ['admin.moderation.index', [], 'Moderasi Forum'],
        ['admin.accounts.index', [], 'Akun'],
        ['admin.lookups.index', ['lookup' => 'kategori'], 'Kategori'],
        ['admin.lookups.index', ['lookup' => 'area'], 'Area'],
    ] as [$routeName, $parameters, $label])
        @php($current = request()->routeIs($routeName) && request()->route('lookup') === ($parameters['lookup'] ?? null))
        <a @class(['btn', 'btn-secondary' => $current, 'btn-outline-secondary' => ! $current])
            href="{{ route($routeName, $parameters) }}" @if ($current) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
