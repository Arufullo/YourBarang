@push('scripts')
    <script src="{{ asset('assets/photo-search.js') }}" defer></script>
@endpush

<details class="photo-search-fallback" id="photo-search-fallback" @if ($errors->photoSearch->any()) open data-reopen @endif>
    <summary>{{ $photo ? 'Ganti Foto' : 'Cari lewat foto' }}</summary>
    <form id="photo-search-form" class="photo-search-form" method="post" action="{{ route('photo-search.store', $filters) }}" enctype="multipart/form-data">
        @csrf
        <div class="photo-dialog-heading">
            <h2 id="photo-search-title">Cari lewat foto</h2>
            <p>Mulai dengan foto seluruh barang. Tambahkan foto ciri khas atau sudut lain jika ada.</p>
        </div>

        <div data-photo-field>
            <figure class="photo-picker-preview" hidden>
                <img width="320" height="180" alt="Pratinjau foto yang dipilih">
                <figcaption></figcaption>
            </figure>
            <div class="photo-picker" id="photo-picker">
                <label for="search-photo" class="photo-picker-label">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m-4 4 4-4 4 4M4 16v4h16v-4"/></svg>
                    <span id="search-photo-label">Pilih Foto</span>
                </label>
                <input class="form-control" type="file" id="search-photo" name="search_photo" accept="image/jpeg,image/png,image/webp"
                    aria-describedby="search-photo-help search-photo-field-error search-photo-error" required>
            </div>
            <p class="field-error" id="search-photo-field-error" role="alert" hidden></p>
        </div>
        <p class="photo-picker-help" id="search-photo-help">JPG, PNG, atau WebP. Maksimal 5 MB per foto.</p>
        <p class="field-error" id="search-photo-error" role="alert" @unless ($errors->photoSearch->any()) hidden @endunless>{{ $errors->photoSearch->first('search_photo') }}</p>

        <details class="photo-extras">
            <summary>Tambah hingga 2 foto (opsional)</summary>
            <div class="photo-extra-fields">
                @foreach (['detail' => 'Foto ciri khas', 'angle' => 'Foto sudut lain'] as $slot => $label)
                    <div class="photo-extra-field" data-photo-field>
                        <label for="search-photo-{{ $slot }}">{{ $label }}</label>
                        <input class="form-control" type="file" id="search-photo-{{ $slot }}" name="extra_photos[{{ $slot }}]"
                            accept="image/jpeg,image/png,image/webp" aria-describedby="search-photo-help search-photo-{{ $slot }}-error">
                        <p class="field-error" id="search-photo-{{ $slot }}-error" role="alert" hidden></p>
                        <figure class="photo-picker-preview" hidden>
                            <img width="96" height="72" alt="Pratinjau {{ strtolower($label) }}">
                            <figcaption></figcaption>
                            <button class="btn btn-outline-secondary" type="button" aria-label="Hapus {{ strtolower($label) }}">Hapus</button>
                        </figure>
                    </div>
                @endforeach
            </div>
        </details>

        <div class="photo-dialog-actions">
            <button class="btn btn-outline-secondary" type="button" id="close-photo-search" hidden>Batal</button>
            <button class="btn btn-primary" type="submit" id="submit-photo-search">Cari</button>
        </div>
        <p class="photo-picker-help" id="photo-search-progress" role="status"></p>
    </form>
</details>
<dialog id="photo-dialog" class="photo-dialog" aria-labelledby="photo-search-title"></dialog>
