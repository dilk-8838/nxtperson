<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RatingScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'rating_id',
        'rating_category_id',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
        ];
    }

    public function rating(): BelongsTo
    {
        return $this->belongsTo(Rating::class, 'rating_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RatingCategory::class, 'rating_category_id');
    }
}
