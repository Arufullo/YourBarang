<section class="panel match-panel" id="saran" aria-labelledby="match-heading" tabindex="-1">
    <div class="section-heading">
        <h2 class="mb-2" id="match-heading">Saran Pasangan</h2>
        @if ($matches->total())
            <span class="small text-muted">{{ $matches->total() }} saran</span>
        @endif
    </div>
    @if ($matches->total())
        <nav class="match-order" aria-label="Urutan saran">
            <a class="btn btn-outline-secondary" @unless ($matchesBySimilarity) aria-current="true" @endunless
                href="{{ route('dashboard', request()->except('saran', 'urutan_saran')) }}#saran">Area &amp; waktu</a>
            <a class="btn btn-outline-secondary" @if ($matchesBySimilarity) aria-current="true" @endif
                href="{{ route('dashboard', [...request()->except('saran'), 'urutan_saran' => 'kemiripan']) }}#saran">Kemiripan</a>
        </nav>
    @endif

    @forelse ($matches as $match)
        @php
            $candidate = $match['report'];
            $reason = $match['same_area'] ? 'Area sama' : 'Area berbeda';
            $when = $match['day_gap'] ? 'selisih '.$match['day_gap'].' hari' : 'tanggal sama';
        @endphp
        <a class="activity-item match-item" href="{{ route('reports.show', $candidate) }}">
            <x-report-photo :report="$candidate" />
            <div class="activity-text">
                <span @class(['kind-label', 'lost' => $candidate->kind === App\Models\Report::LOST])>{{ $candidate->kind }}</span>
                <h3 class="mt-1 mb-0">{{ $candidate->title }}</h3>
                <p>Untuk {{ $match['own']->title }}</p>
                <p>{{ $reason }}, {{ $when }} · {{ $candidate->area->name }}</p>
                @if ($match['similarity'])
                    <p>{{ $match['similarity']['photo_compared'] ? 'Dibandingkan lewat foto dan teks' : 'Dibandingkan lewat teks' }}</p>
                @endif
            </div>
        </a>
    @empty
        <p class="text-muted mb-0">Belum ada laporan yang cocok dengan laporan aktif Anda.</p>
    @endforelse
    @if ($matches->hasPages())
        <div class="mt-3">{{ $matches->links() }}</div>
    @endif
</section>
