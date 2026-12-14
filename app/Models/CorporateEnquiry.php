<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorporateEnquiry extends Model
{
    use HasFactory;

    public const TYPE_CAREER = 'career';

    public const TYPE_CONTACT = 'contact';

    public const TYPE_BUSINESS_PARTNERSHIP = 'business_partnership';

    public const STATUS_NEW = 'new';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_RESPONDED = 'responded';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'enquiry_number',
        'type',
        'name',
        'email',
        'phone',
        'organization_name',
        'vertical',
        'subject',
        'message',
        'resume_path',
        'metadata',
        'status',
        'admin_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
