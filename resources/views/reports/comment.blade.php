<article class="border-bottom pb-3 mb-3" id="komentar-{{ $comment->id }}">
    <strong>{{ $comment->author->name }}</strong>
    <small class="text-muted"><x-wib-time :date="$comment->created_at" /></small>
    <p class="description mb-1">{{ $comment->body }}</p>
    @auth
        @include('reports.complaint-form', ['comment' => $comment])
        @if ($comment->parent_id === null)
            <details class="filter-panel mt-2">
                <summary>Balas</summary>
                <form method="post" action="{{ route('reports.comments.store', $report) }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                    <label class="form-label">
                        Balasan
                        <textarea class="form-control" name="body" rows="2" required maxlength="1000"></textarea>
                    </label>
                    <button class="btn btn-sm btn-primary">Kirim Balasan</button>
                </form>
            </details>
        @endif
    @endauth
</article>
