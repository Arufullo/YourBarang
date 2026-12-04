@extends('layout')

@section('title', $register ? 'Daftar' : 'Masuk')

@section('content')
    <section class="auth-page">
        <h1>{{ $register ? 'Daftar akun' : 'Masuk ke YourBarang' }}</h1>
        <form class="panel" method="post" action="{{ route($register ? 'register' : 'login') }}">
            @csrf
            @if (App\Services\GoogleOAuth::enabled())
                <a class="btn google-sign-in w-100" href="{{ route('google.redirect') }}">
                    <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                        <path fill="#4285f4" d="M43.61 24.46c0-1.36-.12-2.66-.35-3.92H24v7.42h11c-.48 2.4-1.83 4.44-3.86 5.81v4.82h6.58c3.85-3.54 5.89-8.74 5.89-14.13z"/>
                        <path fill="#34a853" d="M24 44c5.4 0 9.94-1.79 13.25-4.85l-6.11-4.73c-1.79 1.2-4.08 1.91-7.14 1.91-5.22 0-9.65-3.53-11.23-8.27H6.46v4.88A20 20 0 0 0 24 44z"/>
                        <path fill="#fbbc05" d="M12.77 28.06a12 12 0 0 1 0-8.12v-4.88H6.46a20.12 20.12 0 0 0 0 17.88l6.31-4.88z"/>
                        <path fill="#ea4335" d="M24 11.67c2.95 0 5.6 1.01 7.68 3.01l5.76-5.76A19.2 19.2 0 0 0 24 4 20 20 0 0 0 6.46 15.06l6.31 4.88C14.35 15.2 18.78 11.67 24 11.67z"/>
                    </svg>
                    Lanjutkan dengan Google
                </a>
                <p class="auth-divider">atau gunakan email dan kata sandi</p>
            @endif
            @if ($register)
                <div class="field-group">
                    <label class="form-label" for="name">Nama</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required minlength="2" maxlength="60">
                </div>
            @endif
            <div class="field-group">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="255">
            </div>
            <div class="field-group">
                <label class="form-label" for="password">Kata sandi</label>
                <input class="form-control" id="password" type="password" name="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required maxlength="72" @if ($register) minlength="8" @endif>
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
