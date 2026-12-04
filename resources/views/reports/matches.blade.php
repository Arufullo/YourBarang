@php
    $detailContext = ['asal' => 'saran'];
    if ($matchesBySimilarity) {
        $detailContext['urutan_saran'] = 'kemiripan';
    }
    if ($matches->currentPage() > 1) {
        $detailContext['saran'] = $matches->currentPage();
    }
@endphp
<section class="panel match-panel" aria-labelledby="saran">
    <header class="match-panel-header">
        <div class="match-panel-title">
            <h2 id="saran" tabindex="-1">Saran Pasangan</h2>
            @if ($matches->total())
                <span>{{ $matches->total() }} saran</span>
            @endif
        </div>
        @if ($matches->total())
            <nav class="match-order" aria-label="Urutan saran">
                <a @unless ($matchesBySimilarity) aria-current="true" @endunless
                    href="{{ route('dashboard', request()->except('saran', 'urutan_saran')) }}#saran">Area &amp; waktu</a>
                <a @if ($matchesBySimilarity) aria-current="true" @endif
                    href="{{ route('dashboard', [...request()->except('saran'), 'urutan_saran' => 'kemiripan']) }}#saran">Kemiripan</a>
            </nav>
        @endif
    </header>

    @if ($matches->count())
        <ul class="match-list">
            @foreach ($matches as $match)
                @php
                    $candidate = $match['report'];
                    $reason = $match['same_area'] ? 'Area sama' : 'Area berbeda';
                    $when = $match['day_gap'] ? 'selisih '.$match['day_gap'].' hari' : 'tanggal sama';
                @endphp
                <li>
                    <a class="match-item" id="pasangan-{{ $match['own']->id }}-{{ $candidate->id }}"
                        href="{{ route('reports.show', ['report' => $candidate, ...$detailContext, 'laporan_asal' => $match['own']->id]) }}">
                        <x-report-photo :report="$candidate" :priority="$loop->first" />
                        <div class="match-item-body">
                            <div class="match-candidate">
                                <span @class(['kind-label', 'lost' => $candidate->kind === App\Models\Report::LOST])>{{ $candidate->kind }}</span>
                                <h3>{{ $candidate->title }}</h3>
                            </div>
                            <div class="match-context">
                                <p>Untuk <strong>{{ $match['own']->title }}</strong></p>
                                <p>{{ $reason }}, {{ $when }} · {{ $candidate->area->name }}</p>
                                @if ($match['similarity']['photo_similar'] ?? false)
                                    <p class="match-evidence"><strong>Foto tampak mirip</strong></p>
                                @endif
                                @if ($match['similarity']['shared_words'] ?? [])
                                    <p class="match-evidence">Kata yang sama <strong>{{ implode(', ', $match['similarity']['shared_words']) }}</strong></p>
                                @endif
                            </div>
                        </div>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                    </a>
                    <details class="dashboard-history match-contact">
                        <summary>Hubungi pelapor</summary>
                        <form method="post" action="{{ route('messages.store') }}">
                            @csrf
                            <input type="hidden" name="recipient_id" value="{{ $candidate->user_id }}">
                            <input type="hidden" name="report_id" value="{{ $candidate->id }}">
                            <label class="form-label" for="pesan-{{ $match['own']->id }}-{{ $candidate->id }}">Pesan tentang {{ $candidate->title }}</label>
                            <textarea class="form-control" id="pesan-{{ $match['own']->id }}-{{ $candidate->id }}" name="body" rows="2" required maxlength="1000"></textarea>
                            <button class="btn btn-primary mt-2" type="submit">Kirim Pesan</button>
                        </form>
                    </details>
                </li>
            @endforeach
        </ul>
    @elseif ($matches->total())
        <div class="match-empty">
            <p>Tidak ada saran di halaman ini.</p>
            <a class="btn btn-outline-secondary" href="{{ route('dashboard', request()->except('saran')) }}#saran">Kembali ke saran pertama</a>
        </div>
    @else
        <div class="match-empty">
            @if ($reports->total())
                <p>Belum ada laporan yang cocok dengan laporan aktif Anda.</p>
                <a class="btn btn-outline-secondary" href="{{ route('reports.index') }}">Jelajahi laporan</a>
            @else
                <p>Buat laporan untuk mulai menerima saran pasangan.</p>
                <a class="btn btn-outline-secondary" href="{{ route('reports.create') }}">Buat laporan</a>
            @endif
        </div>
    @endif
    @if ($matches->hasPages())
        <div class="mt-3">{{ $matches->links() }}</div>
    @endif
</section>
