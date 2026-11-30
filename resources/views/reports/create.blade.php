@extends('layout')

@section('title', 'Buat Laporan')

@section('content')
    <section class="form-page">
        <a class="back-link" href="{{ route('reports.index') }}">← Kembali ke daftar</a>
        <h1>Buat Laporan</h1>
        <form method="post" action="{{ route('reports.store') }}" enctype="multipart/form-data">
            @csrf
            <fieldset class="field-group">
                <legend class="form-label">Jenis laporan</legend>
                <div class="report-type mb-0">
                    @foreach ([App\Models\Report::LOST, App\Models\Report::FOUND] as $kind)
                        <label class="type-option">
                            <input type="radio" name="kind" value="{{ $kind }}" @checked(old('kind', App\Models\Report::LOST) === $kind) required>
                            {{ $kind }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="field-group">
                <label class="form-label" for="title">Nama barang</label>
                <input class="form-control" id="title" name="title" value="{{ old('title') }}" required minlength="5" maxlength="60">
            </div>
            <div class="form-columns">
                @foreach (['category_id' => ['Kategori', $categories], 'area_id' => ['Area kejadian', $areas]] as $field => [$label, $options])
                    <div class="field-group">
                        <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                        <select class="form-select" id="{{ $field }}" name="{{ $field }}" required>
                            <option value="">Pilih {{ strtolower($label) }}</option>
                            @foreach ($options as $option)
                                <option value="{{ $option->id }}" @selected(old($field) == $option->id)>{{ $option->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div class="field-group">
                    <label class="form-label" for="occurred_on">Tanggal kejadian</label>
                    <input class="form-control" type="date" id="occurred_on" name="occurred_on" value="{{ old('occurred_on') }}" max="{{ now('Asia/Jakarta')->toDateString() }}" required>
                </div>
                <div class="field-group">
                    <label class="form-label" for="occurred_at">Jam kejadian (WIB) <span class="optional">(opsional)</span></label>
                    <input class="form-control" type="time" id="occurred_at" name="occurred_at" value="{{ old('occurred_at') }}">
                </div>
            </div>
            <div class="field-group">
                <label class="form-label" for="description">Deskripsi</label>
                <textarea class="form-control" id="description" name="description" rows="4" required minlength="10" maxlength="300">{{ old('description') }}</textarea>
            </div>
            <div class="field-group">
                <label class="form-label" for="photo">Foto barang <span class="optional">(opsional)</span></label>
                <input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help">
                <p class="small text-muted mt-2" id="photo-help">JPG, PNG, atau WebP hingga 5 MB.</p>
            </div>
            <div class="field-group">
                <label class="form-label" for="private_details">Ciri khusus privat <span class="optional">(opsional)</span></label>
                <textarea class="form-control" id="private_details" name="private_details" rows="3" maxlength="300" aria-describedby="private-help">{{ old('private_details') }}</textarea>
                <p class="small text-muted mt-2" id="private-help">Hanya Anda yang dapat melihat ciri khusus ini.</p>
            </div>
            <button class="btn btn-primary">Terbitkan Laporan</button>
        </form>
    </section>
@endsection
