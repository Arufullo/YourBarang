@extends('layout')

@section('title', $register ? 'Daftar' : 'Masuk')

@section('content')
    <section class="auth-page">
        <h1>{{ $register ? 'Daftar akun' : 'Masuk ke YourBarang' }}</h1>
        <form class="panel" method="post" action="{{ route($register ? 'register' : 'login') }}">
            @csrf
            @if ($register)
                <div class="field-group">
                    <label class="form-label" for="name">Nama</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required minlength="2" maxlength="60"
                        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                    <x-field-error name="name" />
                </div>
            @endif
            <div class="field-group">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" autocapitalize="none" spellcheck="false" required maxlength="255"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                <x-field-error name="email" />
            </div>
            <div class="field-group">
                <label class="form-label" for="password">Kata sandi</label>
                <div class="password-field">
                    <input class="form-control" id="password" type="password" name="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" enterkeyhint="{{ $register ? 'next' : 'go' }}" required maxlength="72" @if ($register) minlength="8" @endif
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button class="btn btn-outline-secondary" id="password-visibility" type="button" hidden
                        aria-label="Tampilkan kata sandi" aria-pressed="false"
                        aria-controls="{{ $register ? 'password password_confirmation' : 'password' }}">Lihat</button>
                </div>
                <x-field-error name="password" />
            </div>
            @if ($register)
                <div class="field-group">
                    <label class="form-label" for="password_confirmation">Ulangi kata sandi</label>
                    <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" maxlength="72">
                </div>
            @endif
            <button class="btn btn-primary w-100">{{ $register ? 'Daftar' : 'Masuk' }}</button>
            <p class="small mb-0 mt-3">
                @if ($register)
                    Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
                @else
                    Belum punya akun? <a href="{{ route('register') }}">Daftar</a>
                @endif
            </p>
        </form>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/auth.js') }}" defer></script>
@endpush
