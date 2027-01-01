@extends('layout')

@php($editing = isset($report))
@php($formTitle = $editing ? 'Ubah Laporan' : (isset($lostReport) ? 'Buat Laporan Temuan' : 'Buat Laporan'))

@section('title', $formTitle)

@push('scripts')
    <script src="{{ asset('assets/report-form.js') }}" defer></script>
@endpush

@section('content')
    <section class="form-page">
        <a class="back-link" href="{{ $editing ? route('reports.show', $report) : (isset($lostReport) ? route('reports.show', $lostReport).'#tautan' : route('reports.index')) }}">← Kembali</a>
        <h1>{{ $formTitle }}</h1>
        @isset($lostReport)
            <p class="subtle-note">Temuan ini akan ditautkan ke laporan <strong>{{ $lostReport->title }}</strong>.</p>
        @endisset
        <form method="post" action="{{ $editing ? route('reports.update', $report) : route('reports.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif
            <fieldset class="field-group">
                <legend class="form-label">Jenis laporan</legend>
                @if ($editing)
                    <p class="mb-0">{{ $report->kind }}</p>
                @elseif (isset($lostReport))
                    <p class="mb-0">{{ App\Models\Report::FOUND }}</p>
                    <input type="hidden" name="kind" value="{{ App\Models\Report::FOUND }}">
                    <input type="hidden" name="laporan_hilang" value="{{ $lostReport->id }}">
                @else
                <div class="report-type mb-0">
                    @foreach ([App\Models\Report::LOST, App\Models\Report::FOUND] as $kind)
                        <label class="type-option">
                            <input type="radio" name="kind" value="{{ $kind }}" @checked(old('kind', App\Models\Report::LOST) === $kind) required>
                            {{ $kind }}
                        </label>
                    @endforeach
                </div>
                @endif
                <x-field-error name="kind" />
            </fieldset>
            <div class="field-group">
                <label class="form-label" for="title">Nama barang</label>
                <input class="form-control" id="title" name="title" value="{{ old('title', $report->title ?? '') }}" required minlength="5" maxlength="60" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                <x-field-error name="title" />
            </div>
            <div class="form-columns">
                @foreach (['category_id' => ['Kategori', $categories], 'area_id' => ['Area kejadian', $areas]] as $field => [$label, $options])
                    <div class="field-group">
                        <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                        <select class="form-select" id="{{ $field }}" name="{{ $field }}" required @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                            <option value="">Pilih {{ strtolower($label) }}</option>
                            @foreach ($options as $option)
                                <option value="{{ $option->id }}" @selected(old($field, $report->{$field} ?? null) == $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                        <x-field-error :name="$field" />
                    </div>
                @endforeach
                <div class="field-group">
                    <label class="form-label" for="occurred_on">Tanggal kejadian</label>
                    <input class="form-control" type="date" id="occurred_on" name="occurred_on" value="{{ old('occurred_on', $editing ? $report->occurred_on->toDateString() : '') }}" max="{{ now('Asia/Jakarta')->toDateString() }}" required @error('occurred_on') aria-invalid="true" aria-describedby="occurred_on-error" @enderror>
                    <x-field-error name="occurred_on" />
                </div>
                <div class="field-group">
                    <label class="form-label" for="occurred_at">Jam kejadian (WIB) <span class="optional">(opsional)</span></label>
                    <input class="form-control" type="time" id="occurred_at" name="occurred_at" value="{{ old('occurred_at', substr($report->occurred_at ?? '', 0, 5)) }}" @error('occurred_at') aria-invalid="true" aria-describedby="occurred_at-error" @enderror>
                    <x-field-error name="occurred_at" />
                </div>
            </div>
            <div class="field-group">
                <label class="form-label" for="description">Deskripsi</label>
                <textarea class="form-control" id="description" name="description" rows="4" required minlength="10" maxlength="300" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $report->description ?? '') }}</textarea>
                <x-field-error name="description" />
            </div>
            <div class="field-group">
                <label class="form-label" for="photo">Foto barang <span class="optional">(opsional)</span></label>
                <input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help @error('photo') photo-error @enderror" @error('photo') aria-invalid="true" @enderror>
                <p class="small text-muted mt-2" id="photo-help">JPG, PNG, atau WebP hingga 5 MB.</p>
                <x-field-error name="photo" />
                <img class="report-form-preview rounded mt-2" id="report-photo-preview" alt="Pratinjau foto barang"
                    @if ($editing && $report->photo && $report->isVisible()) src="{{ route('reports.photo', $report) }}" @else hidden @endif>
            </div>
            <div class="field-group">
                <label class="form-label" for="private_details">Ciri khusus privat <span class="optional">(opsional)</span></label>
                <textarea class="form-control" id="private_details" name="private_details" rows="3" maxlength="300" aria-describedby="private-help @error('private_details') private_details-error @enderror" @error('private_details') aria-invalid="true" @enderror>{{ old('private_details', $report->private_details ?? '') }}</textarea>
                <p class="small text-muted mt-2" id="private-help">Hanya Anda yang dapat melihat ciri khusus ini.</p>
                <x-field-error name="private_details" />
            </div>
            <button class="btn btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Terbitkan Laporan' }}</button>
        </form>
    </section>
@endsection
