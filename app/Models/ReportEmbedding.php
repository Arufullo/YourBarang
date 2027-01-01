<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportEmbedding extends Model
{
    protected $primaryKey = 'report_id';

    public $incrementing = false;

    protected $fillable = ['report_id', 'photo_source', 'photo_model', 'photo_vector', 'text_source', 'text_model', 'text_vector'];

    protected function casts(): array
    {
        return ['photo_vector' => 'array', 'text_vector' => 'array'];
    }
}
