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
        <a href="#pesan">Pesan</a>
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

            <div class="panel mt-4">
                <div class="section-heading mb-3">
                    <h2 id="pesan" tabindex="-1">Pesan</h2>
                    <span class="small text-muted">
                        {{ $messages->total() }} pesan
                        @if ($unreadMessagesCount > 0)
                            · {{ $unreadMessagesCount }} baru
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
                                    <textarea class="form-control form-control-sm" name="body" aria-label="Tulis balasan" rows="2" required maxlength="1000" placeholder="Tulis balasan..."></textarea>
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
        <section class="col-lg-5" aria-labelledby="notifications">
            <div class="panel">
                <div class="section-heading mb-3">
                    <h2 id="notifications" tabindex="-1">Notifikasi</h2>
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
                        $targetUrl = $notification->type === App\Notifications\ReportMatchFound::class ? '#saran' : ($data['url']
                            ?? (isset($data['claim_id']) ? route('claims.show', $data['claim_id'])
                            : (isset($data['report_id']) ? route('reports.show', $data['report_id']) : '#notifications')));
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

    @if (App\Services\GoogleOAuth::enabled())
        <section class="panel mt-4" aria-labelledby="google-account-heading">
            <h2 id="google-account-heading">Akun Google</h2>
            @if (auth()->user()->google_sub !== null)
                <p class="text-muted mb-0">Akun Google sudah terhubung.</p>
            @else
                <details class="dashboard-history" @if ($errors->has('password')) open @endif>
                    <summary>Hubungkan akun Google</summary>
                    <form class="google-link-form mt-3" method="post" action="{{ route('google.link') }}">
                        @csrf
                        <label class="form-label" for="google-link-password">Kata sandi YourBarang</label>
                        <input class="form-control" id="google-link-password" type="password" name="password"
                            autocomplete="current-password" @error('password') aria-invalid="true" @enderror required maxlength="72">
                        <p class="small text-muted mt-2 mb-3">Pilih akun Google yang menggunakan email yang sama.</p>
                        <button class="btn btn-primary" type="submit">Hubungkan dengan Google</button>
                    </form>
                </details>
            @endif
        </section>
    @endif
@endsection
