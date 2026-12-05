@props(['report', 'detail' => false, 'priority' => false])

<div @class(['photo-frame', 'detail-photo' => $detail])>
    @if ($report->photo && $report->isVisible())
        <img src="{{ route('reports.photo', $report) }}" alt="Foto {{ $report->title }}" loading="{{ $detail || $priority ? 'eager' : 'lazy' }}"
            @if ($priority) fetchpriority="high" @endif>
    @else
        <span class="photo-empty"><x-interface-icon name="photo" />{{ $report->photo ? 'Foto tidak tersedia' : 'Tanpa foto' }}</span>
    @endif
</div>
