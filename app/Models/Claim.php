<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use Database\Factories\ClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's claim that a found item in custody is theirs.
 *
 * Review fields (`status`, `reviewed_by`, `reviewed_at`, `returned_at`) are set by services only.
 */
#[Fillable([
    'report_id', 'user_id', 'description', 'lost_location', 'lost_date',
    'status', 'reviewed_by', 'reviewed_at', 'returned_at',
])]
class Claim extends Model
{
    /** @use HasFactory<ClaimFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ClaimStatus::class,
            'lost_date' => 'date',
            'reviewed_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    /**
     * The found report being claimed.
     *
     * @return BelongsTo<Report, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    /**
     * The member who made the claim.
     *
     * @return BelongsTo<User, $this>
     */
    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The officer who approved or rejected the claim.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
