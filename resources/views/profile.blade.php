@extends('layout')

@section('title', 'Profil Akun')

@section('content')
    <header class="page-intro dashboard-intro">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="mb-0">Profil Akun</h1>
                <span class="profile-header-badge">{{ $user->isAdmin() ? 'Admin' : 'Pengguna' }}</span>
            </div>
            <p class="mb-0">{{ $user->name }} · {{ $user->email }} · Bergabung {{ $user->created_at->locale('id')->translatedFormat('j F Y') }}</p>
        </div>
        <div class="dashboard-account-actions">
            <a class="btn btn-outline-secondary" href="{{ route('dashboard') }}">Aktivitas Saya</a>
            @can('archive-reports')
                <a class="btn btn-outline-secondary" href="{{ route('admin.completions.index') }}">Verifikasi Selesai</a>
                <a class="btn btn-outline-secondary" href="{{ route('admin.disputes.index') }}">Sengketa Klaim</a>
            @endcan
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-outline-secondary">Keluar</button>
            </form>
        </div>
    </header>

    <section class="row g-3 mb-4" aria-label="Ringkasan akun">
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="small text-muted">Total Laporan</div>
                <div class="fs-3 fw-semibold">{{ $stats['total_reports'] }}</div>
                <div class="small text-muted">{{ $stats['lost_open'] }} hilang · {{ $stats['found_open'] }} temuan aktif</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="small text-muted">Barang Ketemu</div>
                <div class="fs-3 fw-semibold">{{ $stats['completed_reports'] }}</div>
                <div class="small text-muted">Berstatus Selesai</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="small text-muted">Klaim Diajukan</div>
                <div class="fs-3 fw-semibold">{{ $stats['claims_submitted'] }}</div>
                <div class="small text-muted">Sebagai pencari</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="small text-muted">Klaim Masuk</div>
                <div class="fs-3 fw-semibold">{{ $stats['claims_received'] }}</div>
                <div class="small text-muted">Pada temuan Anda</div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <section class="col-lg-6" aria-labelledby="profil-identitas">
            <div class="panel mb-4">
                <h2 id="profil-identitas">Ubah Nama Akun</h2>
                <form method="post" action="{{ route('profile.update') }}" class="mt-3">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label" for="profile-email">Email</label>
                        <input class="form-control" id="profile-email" type="email" value="{{ $user->email }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="profile-name">Nama lengkap</label>
                        <input class="form-control" id="profile-name" name="name" type="text" value="{{ old('name', $user->name) }}" required minlength="2" maxlength="60">
                    </div>
                    <button class="btn btn-primary" type="submit">Simpan Nama</button>
                </form>
            </div>

            <div class="panel">
                <h2 id="profil-sandi">Ubah Kata Sandi</h2>
                <form method="post" action="{{ route('profile.password') }}" class="mt-3">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Kata sandi saat ini</label>
                        <input class="form-control" id="current_password" name="current_password" type="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Kata sandi baru</label>
                        <input class="form-control" id="password" name="password" type="password" required minlength="8" maxlength="72">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">Konfirmasi kata sandi baru</label>
                        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72">
                    </div>
                    <button class="btn btn-primary" type="submit">Perbarui Kata Sandi</button>
                </form>
            </div>
        </section>

        <section class="col-lg-6" aria-labelledby="profil-laporan">
            <div class="panel h-100">
                <div class="section-heading mb-3">
                    <h2 id="profil-laporan" class="mb-0">Laporan Terbaru Saya</h2>
                    <a class="small" href="{{ route('dashboard') }}#my-reports">Lihat semua</a>
                </div>
                @forelse ($recentReports as $report)
                    <article class="border-bottom pb-3 mb-3">
                        <h3 class="h6 mb-1"><a href="{{ route('reports.show', $report) }}">{{ $report->title }}</a></h3>
                        <div class="label-row">
                            <span @class(['kind-label', 'lost' => $report->kind === App\Models\Report::LOST])>{{ $report->kind }}</span>
                            <span @class(['status-label', 'status-found' => $report->status === App\Models\Report::COMPLETED])>{{ $report->status }}</span>
                            <small class="text-muted">{{ $report->area->name }} · {{ $report->category->name }}</small>
                        </div>
                    </article>
                @empty
                    <p class="text-muted mb-0">Belum ada laporan. <a href="{{ route('reports.create') }}">Buat laporan pertama Anda</a>.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
