@props(['report', 'detail' => false, 'priority' => false])

<div @class(['photo-frame', 'detail-photo' => $detail])>
    @if ($report->photo)
        <img src="{{ route('reports.photo', $report) }}" alt="Foto {{ $report->title }}" loading="{{ $detail || $priority ? 'eager' : 'lazy' }}"
            @if ($priority) fetchpriority="high" @endif>
    @else
        <span>Tanpa foto</span>
    @endif
</div>
