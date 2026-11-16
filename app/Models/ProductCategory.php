<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
    ];

    /**
     * Get sanitized icon name.
     */
    public function getIconAttribute(?string $value): string
    {
        if (empty($value) || preg_match('/[^\x20-\x7E]/', $value)) {
            return 'box';
        }

        return $value;
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_slug', 'slug');
    }
}
