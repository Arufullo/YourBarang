@extends('layout')

@section('title', 'Kelola Akun')

@section('content')
    <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a>
    <h1 class="mb-4">Kelola Akun</h1>
    @include('admin.navigation')

    @forelse ($accounts as $account)
        <article class="panel d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div class="text-break">
                <h2 class="h5 mb-1">{{ $account->name }}</h2>
                <p class="mb-0 text-muted">{{ $account->email }} · {{ $account->isAdmin() ? 'Admin' : 'Pengguna' }}</p>
                <p class="mb-0">{{ $account->active ? 'Aktif' : 'Nonaktif' }}</p>
            </div>
            @if ($account->id !== auth()->id())
                <form method="post" action="{{ route('admin.accounts.update', $account) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="active" value="{{ $account->active ? '0' : '1' }}">
                    <button class="btn btn-outline-secondary" aria-label="{{ $account->active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $account->name }}">
                        {{ $account->active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                </form>
            @endif
        </article>
    @empty
        <p>Belum ada akun.</p>
    @endforelse
    {{ $accounts->links() }}
@endsection
