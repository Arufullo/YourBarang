@extends('layout')

@section('title', 'Ajukan Klaim')

@section('content')
    <section class="form-page">
        <a class="back-link" href="{{ route('reports.show', $report) }}">← Kembali ke laporan</a>
        <h1>Ajukan Klaim</h1>
        <form class="panel" method="post" action="{{ route('claims.store', $report) }}" enctype="multipart/form-data">
            @csrf
            <h2>{{ $report->title }}</h2>
            <div class="field-group">
                <label class="form-label" for="evidence">Bukti kepemilikan</label>
                <textarea class="form-control" id="evidence" name="evidence" rows="4" required minlength="10" maxlength="600" aria-describedby="evidence-help">{{ old('evidence') }}</textarea>
                <p id="evidence-help" class="small text-muted mt-2">Jelaskan ciri barang yang hanya Anda ketahui. Bukti hanya terlihat oleh Anda dan penemu.</p>
            </div>
            <div class="field-group">
                <label class="form-label" for="attachment">Lampiran foto <span class="optional">(opsional)</span></label>
                <input class="form-control" type="file" id="attachment" name="attachment" accept="image/jpeg,image/png,image/webp">
                <p class="small text-muted mt-2">JPG, PNG, atau WebP hingga 5 MB.</p>
            </div>
            @if ($lostReports->isNotEmpty())
                <div class="field-group">
                    <label class="form-label" for="lost_report_id">Laporan hilang milik Anda <span class="optional">(opsional)</span></label>
                    <select class="form-select" id="lost_report_id" name="lost_report_id">
                        <option value="">Tanpa laporan terkait</option>
                        @foreach ($lostReports as $lost)
                            <option value="{{ $lost->id }}" @selected(old('lost_report_id', $selectedLostReportId ?? null) == $lost->id)>{{ $lost->title }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button class="btn btn-primary w-100">Kirim Klaim</button>
        </form>
    </section>
@endsection
