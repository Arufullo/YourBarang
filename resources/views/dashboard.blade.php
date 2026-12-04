@extends('layout')

@section('title', 'Aktivitas Saya')

@section('content')
    <header class="page-intro dashboard-intro">
        <div>
            <h1>Aktivitas Saya</h1>
            <p>{{ auth()->user()->name }}</p>
        </div>
        <div class="dashboard-account-actions">
            @can('archive-reports')
                <a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}">Kelola Barang Ketemu</a>
            @endcan
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-outline-secondary">Keluar</button>
            </form>
        </div>
    </header>

    <nav class="dashboard-jumps" aria-label="Bagian Aktivitas Saya">
        <a href="#saran">Saran</a>
        <a href="#my-reports">Laporan</a>
        <a href="#my-claims">Klaim</a>
        <a href="#notifications">Notifikasi</a>
    </nav>

    @include('reports.matches')

    <div class="row g-4 dashboard-remainder">
        <section class="col-lg-7" aria-labelledby="my-reports">
            <div class="panel">
                <div class="section-heading">
                    <h2 id="my-reports" tabindex="-1">Laporan Saya</h2>
                    <span class="small text-muted">{{ $reports->total() }} laporan</span>
                </div>
                @forelse ($reports as $report)
                    <article class="border-bottom pb-3 mb-3">
                        <h3 class="mb-2">
                            @if ($report->isVisible())
                                <a href="{{ route('reports.show', $report) }}">{{ $report->title }}</a>
                            @else
                                {{ $report->title }}
                            @endif
                        </h3>
                        <div class="label-row">
                            <span @class(['kind-label', 'lost' => $report->kind === App\Models\Report::LOST])>{{ $report->kind }}</span>
                            <span class="status-label">{{ $report->status }}</span>
                            <small class="text-muted"><x-wib-time :date="$report->status_updated_at" /></small>
                        </div>
                        <details class="dashboard-history mt-2">
                            <summary class="small">Riwayat status</summary>
                            <ul class="small ps-3 mt-2 mb-0">
                                @foreach ($report->history as $event)
                                    <li class="mb-1">{{ $event->status }} · <x-wib-time :date="$event->created_at" /> · {{ $event->actor?->name ?? 'Sistem' }}
                                        @if ($event->reason)
                                            <div class="text-muted">{{ $event->reason }}</div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    </article>
                @empty
                    <p class="text-muted mb-0">Belum ada laporan. <a href="{{ route('reports.create') }}">Buat laporan</a></p>
                @endforelse
                {{ $reports->withQueryString()->links() }}
            </div>
            <div class="panel mt-4">
                <h2 id="my-claims" tabindex="-1">Klaim dan Pengambilan</h2>
                @forelse ($claims as $claim)
                    <div class="activity-item">
                        <div class="activity-text">
                            <h3><a href="{{ route('claims.show', $claim) }}">{{ $claim->foundReport->title }}</a></h3>
                            <p>{{ $claim->foundReport->user_id === auth()->id() ? 'Klaim masuk' : 'Klaim Anda' }} · {{ $claim->status }}
                                @if ($claim->latestHandover?->isComplete())
                                    · Serah terima selesai
                                @elseif ($claim->latestHandover && ! $claim->latestHandover->cancelled_at)
                                    · <x-wib-time :date="$claim->latestHandover->scheduled_at" />
                                @endif
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Belum ada klaim atau jadwal pengambilan.</p>
                @endforelse
                {{ $claims->withQueryString()->links() }}
            </div>
        </section>
        <section class="col-lg-5" aria-labelledby="notifications">
            <div class="panel">
                <h2 id="notifications" tabindex="-1">Notifikasi</h2>
                @forelse ($notifications as $notification)
                    <article class="border-bottom mb-3 pb-3">
                        <h3>
                            @if ($notification->type === App\Notifications\ReportMatchFound::class)
                                <a href="#saran">{{ $notification->data['title'] }}</a>
                            @else
                                <a href="{{ route('claims.show', $notification->data['claim_id']) }}">{{ $notification->data['title'] }}</a>
                            @endif
                        </h3>
                        <p class="mb-1">{{ $notification->data['message'] }}</p>
                        <small class="text-muted"><x-wib-time :date="$notification->created_at" /></small>
                    </article>
                @empty
                    <p class="text-muted mb-0">Belum ada notifikasi.</p>
                @endforelse
                {{ $notifications->withQueryString()->links() }}
            </div>
        </section>
    </div>
@endsection
