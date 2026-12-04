@push('scripts')
    <script src="{{ asset('assets/photo-search.js') }}" defer></script>
@endpush

<details class="photo-search-fallback" id="photo-search-fallback" @if ($errors->photoSearch->any()) open data-reopen @endif>
    <summary>{{ $photo ? 'Ganti Foto' : 'Cari lewat foto' }}</summary>
    <form id="photo-search-form" class="photo-search-form" method="post" action="{{ route('photo-search.store', $filters) }}" enctype="multipart/form-data">
        @csrf
        <div class="photo-dialog-heading">
            <h2 id="photo-search-title">Cari lewat foto</h2>
            <p>Gunakan foto yang memperlihatkan barang dengan jelas.</p>
        </div>

        <figure class="photo-picker-preview" id="search-photo-preview" hidden>
            <img width="320" height="180" alt="Pratinjau foto yang dipilih">
            <figcaption id="search-photo-name"></figcaption>
        </figure>

        <div class="photo-picker" id="photo-picker">
            <label for="search-photo" class="photo-picker-label">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m-4 4 4-4 4 4M4 16v4h16v-4"/></svg>
                <span id="search-photo-label">Pilih Foto</span>
            </label>
            <input class="form-control" type="file" id="search-photo" name="search_photo" accept="image/jpeg,image/png,image/webp"
                aria-label="Pilih Foto" aria-describedby="search-photo-help search-photo-error" @if ($errors->photoSearch->any()) aria-invalid="true" @endif required>
        </div>
        <p class="photo-picker-help" id="search-photo-help">JPG, PNG, atau WebP. Maksimal 5 MB.</p>
        <p class="field-error" id="search-photo-error" role="alert">{{ $errors->photoSearch->first('search_photo') }}</p>

        <div class="photo-dialog-actions">
            <button class="btn btn-outline-secondary" type="button" id="close-photo-search" hidden>Batal</button>
            <button class="btn btn-primary" type="submit" id="submit-photo-search">Cari</button>
        </div>
        <p class="photo-picker-help" id="photo-search-progress" role="status"></p>
    </form>
</details>
<dialog id="photo-dialog" class="photo-dialog" aria-labelledby="photo-search-title"></dialog>
