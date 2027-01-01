<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['report_id', 'comment_id', 'reporter_id', 'reason'])]
class Complaint extends Model
{
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function moderatorWhoHid(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }

    public function moderatorWhoRestored(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by');
    }

    protected function casts(): array
    {
        return ['hidden_at' => 'datetime', 'restored_at' => 'datetime'];
    }
}
