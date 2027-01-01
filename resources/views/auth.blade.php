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
                <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255"
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                <x-field-error name="email" />
            </div>
            <div class="field-group">
                <label class="form-label" for="password">Kata sandi</label>
                <div class="position-relative">
                    <input class="form-control pe-5" id="password" type="password" name="password"
                        autocomplete="{{ $register ? 'new-password' : 'current-password' }}"
                        required maxlength="72"
                        @if ($register)
                            minlength="8"
                            pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"
                            title="Kata sandi minimal 8 karakter dan harus mengandung kombinasi huruf serta angka."
                        @endif
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button class="btn border-0 bg-transparent position-absolute top-50 end-0 translate-middle-y px-3 text-secondary toggle-password"
                        type="button" data-target="password" aria-label="Tampilkan kata sandi">
                        <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="icon-eye-off d-none" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                            <line x1="1" y1="1" x2="23" y2="23"></line>
                        </svg>
                    </button>
                </div>
                @if ($register)
                    <div class="form-text">Minimal 8 karakter, kombinasi huruf dan angka.</div>
                @endif
                <x-field-error name="password" />
            </div>
            @if ($register)
                <div class="field-group">
                    <label class="form-label" for="password_confirmation">Konfirmasi kata sandi</label>
                    <div class="position-relative">
                        <input class="form-control pe-5" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" maxlength="72">
                        <button class="btn border-0 bg-transparent position-absolute top-50 end-0 translate-middle-y px-3 text-secondary toggle-password"
                            type="button" data-target="password_confirmation" aria-label="Tampilkan konfirmasi kata sandi">
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-eye-off d-none" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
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