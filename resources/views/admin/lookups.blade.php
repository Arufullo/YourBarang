@extends('layout')

@section('title', 'Kelola '.$label)

@section('content')
    <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a>
    <h1 class="mb-4">Kelola {{ $label }}</h1>
    @include('admin.navigation')

    <section class="panel mb-4" aria-labelledby="lookup-form-title" id="form-data">
        <h2 id="lookup-form-title">{{ $editing ? 'Ubah' : 'Tambah' }} {{ $label }}</h2>
        <form method="post" action="{{ $editing ? route('admin.lookups.update', [$lookup, $editing]) : route('admin.lookups.store', $lookup) }}" class="mt-3">
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif
            <div class="row g-3 align-items-end">
                <div class="col-sm">
                    <label class="form-label" for="name">Nama {{ strtolower($label) }}</label>
                    <input @class(['form-control', 'is-invalid' => $errors->has('name')]) id="name" name="name"
                        value="{{ old('name', $editing?->name) }}" maxlength="255" required
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    <x-field-error name="name" />
                </div>
                <div class="col-sm-auto">
                    <label class="form-label" for="active">Status</label>
                    <select class="form-select" id="active" name="active" required>
                        <option value="1" @selected(old('active', $editing?->active ?? true))>Aktif</option>
                        <option value="0" @selected(! old('active', $editing?->active ?? true))>Nonaktif</option>
                    </select>
                </div>
                <div class="col-sm-auto d-flex gap-2">
                    <button class="btn btn-primary">Simpan</button>
                    @if ($editing)
                        <a class="btn btn-outline-secondary" href="{{ route('admin.lookups.index', $lookup) }}">Batal</a>
                    @endif
                </div>
            </div>
        </form>
    </section>

    <section aria-label="Daftar {{ strtolower($label) }}">
        @forelse ($entries as $entry)
            <article class="panel d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                <div class="text-break">
                    <h2 class="h5 mb-1">{{ $entry->name }}</h2>
                    <p class="mb-0">{{ $entry->active ? 'Aktif' : 'Nonaktif' }}</p>
                </div>
                <a class="btn btn-outline-secondary" href="{{ route('admin.lookups.index', [$lookup, $entry]) }}#form-data"
                    aria-label="Ubah {{ strtolower($label) }} {{ $entry->name }}">Ubah</a>
            </article>
        @empty
            <p>Belum ada {{ strtolower($label) }}.</p>
        @endforelse
        {{ $entries->links() }}
    </section>
@endsection
