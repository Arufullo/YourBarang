@push('scripts')
    <script src="{{ asset('assets/photo-search.js') }}" defer></script>
@endpush

<details class="filter-panel mb-3" id="photo-search-fallback" @if ($errors->photoSearch->any()) open data-reopen @endif>
    <summary>{{ $photo ? 'Ganti Foto' : 'Cari lewat foto' }}</summary>
    <div class="panel mt-2">
        <form id="photo-search-form" method="post" action="{{ route('photo-search.store', $filters) }}" enctype="multipart/form-data">
            @csrf
            <div class="dialog-head">
                <h2 id="photo-search-title">Cari lewat foto</h2>
            </div>
            <p class="text-muted">Pilih foto yang menampilkan barang dengan jelas.</p>
            <label class="form-label" for="search-photo">Pilih Foto</label>
            <input class="form-control" type="file" id="search-photo" name="search_photo" accept="image/jpeg,image/png,image/webp"
                aria-describedby="search-photo-help search-photo-error" @if ($errors->photoSearch->any()) aria-invalid="true" @endif required>
            <p class="small text-muted mt-2 mb-0" id="search-photo-help">JPG, PNG, atau WebP. Maksimal 5 MB.</p>
            <p class="field-error" id="search-photo-error" aria-live="polite">{{ $errors->photoSearch->first('search_photo') }}</p>
            <div class="upload-preview" id="search-photo-preview" hidden>
                <img width="80" height="64" alt="Pratinjau foto yang dipilih">
                <span></span>
            </div>
            <div class="dialog-actions">
                <button class="btn btn-outline-secondary" type="button" id="close-photo-search" hidden>Batal</button>
                <button class="btn btn-primary" type="submit" id="submit-photo-search">Cari</button>
            </div>
            <p class="small text-muted mt-2 mb-0" id="photo-search-progress" role="status" hidden>Foto sedang diproses.</p>
        </form>
    </div>
</details>
<dialog id="photo-dialog" aria-labelledby="photo-search-title"></dialog>
