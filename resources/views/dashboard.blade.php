@extends('layout')

@section('title', 'Aktivitas Saya')

@section('content')
    <div class="section-heading mb-4">
        <div>
            <h1 class="mb-1">Aktivitas Saya</h1>
            <p class="text-muted mb-0">{{ auth()->user()->name }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('archive-reports')
                <a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}">Kelola Barang Ketemu</a>
            @endcan
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-outline-secondary">Keluar</button>
            </form>
        </div>
    </div>

    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Bagian aktivitas">
        <a class="btn btn-sm btn-outline-secondary" href="#laporan-saya">Laporan ({{ $reports->total() }})</a>
        <a class="btn btn-sm btn-outline-secondary" href="#klaim">Klaim ({{ $claims->total() }})</a>
        <a class="btn btn-sm btn-outline-secondary" href="#pesan">
            Pesan ({{ $messages->total() }})
            @if ($unreadMessagesCount > 0)
                <span class="badge text-bg-danger ms-1">{{ $unreadMessagesCount }} baru</span>
            @endif
        </a>
        <a class="btn btn-sm btn-outline-secondary" href="#saran">Saran ({{ $suggestions->count() }})</a>
        <a class="btn btn-sm btn-outline-secondary" href="#notifikasi">
            Notifikasi
            @if ($unreadNotificationsCount > 0)
                <span class="badge text-bg-danger ms-1">{{ $unreadNotificationsCount }} baru</span>
            @endif
        </a>
    </nav>

    <div class="row g-4">
        <section class="col-lg-7" aria-labelledby="laporan-saya">
            <div class="panel" id="laporan-saya">
                <div class="section-heading">
                    <h2>Laporan Saya</h2>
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

            <div class="panel mt-4" id="klaim">
                <h2>Klaim dan Pengambilan</h2>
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

            <div class="panel mt-4" id="pesan">
                <div class="section-heading mb-3">
                    <h2>Pesan</h2>
                    <span class="small text-muted">
                        {{ $messages->total() }} pesan
                        @if ($unreadMessagesCount > 0)
                            · {{ $unreadMessagesCount }} belum dibaca
                        @endif
                    </span>
                </div>
                @forelse ($messages as $message)
                    @php
                        $isIncoming = $message->recipient_id === auth()->id();
                        $peer = $isIncoming ? $message->sender : $message->recipient;
                    @endphp
                    <article class="border-bottom pb-3 mb-3">
                        <div class="section-heading mb-1">
                            <h3 class="mb-0">
                                {{ $isIncoming ? 'Dari' : 'Kepada' }} {{ $peer->name }}
                                @if ($isIncoming && $message->read_at === null)
                                    <span class="badge text-bg-danger ms-1">Baru</span>
                                @endif
                            </h3>
                            <small class="text-muted"><x-wib-time :date="$message->created_at" /></small>
                        </div>
                        @if ($message->report)
                            <p class="small text-muted mb-1">
                                Terkait laporan:
                                @if ($message->report->isVisible())
                                    <a href="{{ route('reports.show', $message->report) }}">{{ $message->report->title }}</a>
                                @else
                                    {{ $message->report->title }}
                                @endif
                            </p>
                        @elseif ($message->claim)
                            <p class="small text-muted mb-1">
                                Terkait klaim: <a href="{{ route('claims.show', $message->claim) }}">{{ $message->claim->foundReport->title }}</a>
                            </p>
                        @endif
                        <p class="mb-2">{{ $message->body }}</p>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($isIncoming && $message->read_at === null)
                                <form method="post" action="{{ route('messages.read', $message) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary">Tandai dibaca</button>
                                </form>
                            @elseif ($isIncoming && $message->read_at !== null)
                                <small class="text-muted">Dibaca <x-wib-time :date="$message->read_at" /></small>
                            @endif
                            <details class="dashboard-history">
                                <summary class="small">Balas</summary>
                                <form method="post" action="{{ route('messages.store') }}" class="mt-2">
                                    @csrf
                                    <input type="hidden" name="recipient_id" value="{{ $peer->id }}">
                                    @if ($message->report_id)
                                        <input type="hidden" name="report_id" value="{{ $message->report_id }}">
                                    @endif
                                    @if ($message->claim_id)
                                        <input type="hidden" name="claim_id" value="{{ $message->claim_id }}">
                                    @endif
                                    <textarea class="form-control form-control-sm" name="body" rows="2" required maxlength="1000" placeholder="Tulis balasan..."></textarea>
                                    <button class="btn btn-sm btn-primary mt-2">Kirim Pesan</button>
                                </form>
                            </details>
                        </div>
                    </article>
                @empty
                    <p class="text-muted mb-0">Belum ada pesan privat.</p>
                @endforelse
                {{ $messages->withQueryString()->links() }}
            </div>
        </section>

        <section class="col-lg-5" aria-labelledby="saran-heading">
            <div class="panel mb-4" id="saran">
                <div class="section-heading mb-3">
                    <h2 id="saran-heading">Saran Pasangan Laporan</h2>
                    <span class="small text-muted">{{ $suggestions->count() }} saran</span>
                </div>
                @forelse ($suggestions as $suggestion)
                    @php
                        $matched = $suggestion['matched_report'];
                        $userReport = $suggestion['user_report'];
                    @endphp
                    <article class="border-bottom pb-3 mb-3">
                        <h3 class="mb-1">
                            <a href="{{ route('reports.show', $matched) }}">{{ $matched->title }}</a>
                        </h3>
                        <div class="label-row mb-1">
                            <span @class(['kind-label', 'lost' => $matched->kind === App\Models\Report::LOST])>{{ $matched->kind }}</span>
                            <span class="status-label">{{ $matched->status }}</span>
                            <small class="text-muted">Untuk "{{ $userReport->title }}"</small>
                        </div>
                        <p class="small text-muted mb-2">{{ $suggestion['reason'] }}</p>
                        <details class="dashboard-history">
                            <summary class="small">Hubungi pelapor ({{ $matched->owner->name }})</summary>
                            <form method="post" action="{{ route('messages.store') }}" class="mt-2">
                                @csrf
                                <input type="hidden" name="recipient_id" value="{{ $matched->user_id }}">
                                <input type="hidden" name="report_id" value="{{ $matched->id }}">
                                <textarea class="form-control form-control-sm" name="body" rows="2" required maxlength="1000" placeholder="Tanyakan detail barang..."></textarea>
                                <button class="btn btn-sm btn-primary mt-2">Kirim Pesan</button>
                            </form>
                        </details>
                    </article>
                @empty
                    <p class="text-muted mb-0">Belum ada saran pasangan laporan yang cocok.</p>
                @endforelse
            </div>

            <div class="panel" id="notifikasi">
                <div class="section-heading mb-3">
                    <h2>Notifikasi</h2>
                    @if ($unreadNotificationsCount > 0)
                        <form method="post" action="{{ route('notifications.readAll') }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-secondary">Tandai semua dibaca</button>
                        </form>
                    @endif
                </div>
                @forelse ($notifications as $notification)
                    @php
                        $data = $notification->data;
                        $targetUrl = $data['url']
                            ?? (isset($data['claim_id']) ? route('claims.show', $data['claim_id'])
                            : (isset($data['report_id']) ? route('reports.show', $data['report_id']) : '#notifikasi'));
                    @endphp
                    <article class="border-bottom mb-3 pb-3">
                        <div class="section-heading mb-1">
                            <h3 class="mb-0">
                                <a href="{{ $targetUrl }}">{{ $data['title'] }}</a>
                                @if ($notification->read_at === null)
                                    <span class="badge text-bg-danger ms-1">Baru</span>
                                @endif
                            </h3>
                        </div>
                        <p class="mb-1">{{ $data['message'] }}</p>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <small class="text-muted"><x-wib-time :date="$notification->created_at" /></small>
                            @if ($notification->read_at === null)
                                <form method="post" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary">Tandai dibaca</button>
                                </form>
                            @else
                                <small class="text-muted">Dibaca <x-wib-time :date="$notification->read_at" /></small>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="text-muted mb-0">Belum ada notifikasi.</p>
                @endforelse
                {{ $notifications->withQueryString()->links() }}
            </div>
        </section>
    </div>
@endsection
