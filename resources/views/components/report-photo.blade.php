@props(['report', 'detail' => false])

<div @class(['photo-frame', 'detail-photo' => $detail])>
    @if ($report->photo)
        <img src="{{ route('reports.photo', $report) }}" alt="Foto {{ $report->title }}" loading="{{ $detail ? 'eager' : 'lazy' }}">
    @else
        <span>Tanpa foto</span>
    @endif
</div>
