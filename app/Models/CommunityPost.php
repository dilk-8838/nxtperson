<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'crop_slug',
        'category',
        'title',
        'content',
        'language',
        'likes_count',
        'comments_count',
        'is_pinned',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'likes_count' => 'integer',
            'comments_count' => 'integer',
            'is_pinned' => 'boolean',
        ];
    }

    /**
     * Author farmer of the community discussion post.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Associated crop record if mapped.
     */
    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class, 'crop_slug', 'slug');
    }

    /**
     * Images attached to this post.
     */
    public function images(): HasMany
    {
        return $this->hasMany(CommunityPostImage::class, 'post_id');
    }

    /**
     * Comments and expert responses on this post.
     */
    public function comments(): HasMany
    {
        return $this->hasMany(CommunityComment::class, 'post_id');
    }

    /**
     * Likes received on this post.
     */
    public function likes(): HasMany
    {
        return $this->hasMany(CommunityLike::class, 'post_id');
    }

    /**
     * Reports submitted against this post.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(CommunityReport::class, 'post_id');
    }

    /**
     * Check if a given user has liked this post.
     */
    public function isLikedByUser(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->likes()->where('user_id', $user->id)->exists();
    }
}
