@extends('layout')

@section('content')
    <header class="panel account-overview">
        <div class="account-identity">
            <span class="account-avatar" aria-hidden="true">
                {{ \Illuminate\Support\Str::of($user->name)->squish()->explode(' ')->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}
            </span>
            <div>
                <span class="profile-header-badge">{{ $user->isAdmin() ? 'Admin' : 'Pengguna' }}</span>
                <h1>{{ $user->name }}</h1>
                <p>{{ $user->email }} <span aria-hidden="true">·</span> Bergabung {{ $user->created_at->locale('id')->translatedFormat('j F Y') }}</p>
            </div>
        </div>

        <dl class="account-stats" aria-label="Ringkasan akun">
            @foreach ([
                ['Total Laporan', $stats['total_reports'], $stats['lost_open'].' hilang · '.$stats['found_open'].' temuan aktif'],
                ['Barang Ketemu', $stats['completed_reports'], 'Berstatus Selesai'],
                ['Klaim Diajukan', $stats['claims_submitted'], 'Sebagai pencari'],
                ['Klaim Masuk', $stats['claims_received'], 'Pada temuan Anda'],
            ] as [$label, $count, $description])
                <div class="account-stat">
                    <dt>{{ $label }}</dt>
                    <dd>{{ $count }} <small>{{ $description }}</small></dd>
                </div>
            @endforeach
        </dl>
    </header>

    <nav class="account-navigation" aria-label="Navigasi akun">
        <a href="{{ route('profile.show') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>Profil</a>
        <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Aktivitas Saya</a>
    </nav>

    @can('archive-reports')
        <nav class="dashboard-account-actions mb-4" aria-label="Pengelolaan admin">
            <a class="btn btn-outline-secondary" href="{{ route('admin.completions.index') }}">Verifikasi Selesai</a>
            <a class="btn btn-outline-secondary" href="{{ route('admin.disputes.index') }}">Sengketa Klaim</a>
            @if (request()->routeIs('dashboard'))
                <a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}">Kelola Barang Ketemu</a>
                <a class="btn btn-outline-secondary" href="{{ route('admin.moderation.index') }}">Moderasi Forum</a>
            @endif
        </nav>
    @endcan

    @yield('account-content')
@endsection
