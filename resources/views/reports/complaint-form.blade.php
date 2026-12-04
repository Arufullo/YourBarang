<details class="filter-panel mt-2">
    <summary>{{ isset($comment) ? 'Laporkan komentar' : 'Laporkan laporan' }}</summary>
    <form action="{{ route('reports.complaints.store', $report) }}" method="post" class="mt-2">
        @csrf
        @isset($comment)
            <input type="hidden" name="comment_id" value="{{ $comment->id }}">
        @endisset
        <label class="form-label">
            Alasan aduan
            <textarea class="form-control" name="reason" rows="2" required minlength="10" maxlength="300"></textarea>
        </label>
        <button class="btn btn-sm btn-outline-secondary">Kirim Aduan</button>
    </form>
</details>
