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
