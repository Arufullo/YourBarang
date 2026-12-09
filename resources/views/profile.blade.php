@extends('account-layout')

@section('title', 'Profil Akun')

@section('account-content')
    <div class="account-profile-forms">
        <section class="panel" aria-labelledby="profil-identitas">
            <h2 id="profil-identitas">Ubah Nama Akun</h2>
            <form method="post" action="{{ route('profile.update') }}" class="mt-3">
                @csrf
                @method('PATCH')
                <div class="mb-3">
                    <label class="form-label" for="profile-email">Email</label>
                    <input class="form-control" id="profile-email" type="email" value="{{ $user->email }}" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="profile-name">Nama lengkap</label>
                    <input class="form-control" id="profile-name" name="name" type="text" value="{{ old('name', $user->name) }}" required minlength="2" maxlength="60">
                </div>
                <button class="btn btn-primary" type="submit">Simpan Nama</button>
            </form>
        </section>

        <section class="panel" aria-labelledby="profil-sandi">
            <h2 id="profil-sandi">Ubah Kata Sandi</h2>
            <form method="post" action="{{ route('profile.password') }}" class="mt-3">
                @csrf
                @method('PATCH')
                <div class="mb-3">
                    <label class="form-label" for="current_password">Kata sandi saat ini</label>
                    <input class="form-control" id="current_password" name="current_password" type="password" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Kata sandi baru</label>
                    <input class="form-control" id="password" name="password" type="password" required minlength="8" maxlength="72">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password_confirmation">Konfirmasi kata sandi baru</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72">
                </div>
                <button class="btn btn-primary" type="submit">Perbarui Kata Sandi</button>
            </form>
        </section>
    </div>
@endsection
