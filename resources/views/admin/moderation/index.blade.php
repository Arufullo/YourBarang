@extends('layout')

@section('title', 'Moderasi Forum')

@section('content')
    <a class="back-link" href="{{ route('admin.reports.index') }}">← Kelola Barang Ketemu</a>
    <h1>Moderasi Forum</h1>
    <div class="table-responsive panel">
        <table class="table align-middle mb-0">
            <thead><tr><th scope="col">Konten</th><th scope="col">Tanggal aduan</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($complaints as $complaint)
                    <tr>
                        <td><a href="{{ route('admin.moderation.show', $complaint) }}">{{ $complaint->comment_id ? 'Komentar pada ' : '' }}{{ $complaint->report->title }}</a></td>
                        <td><x-wib-time :date="$complaint->created_at" /></td>
                        <td>{{ $complaint->restored_at ? 'Dipulihkan' : ($complaint->hidden_at ? 'Disembunyikan' : 'Menunggu') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Belum ada aduan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $complaints->links() }}</div>
@endsection
