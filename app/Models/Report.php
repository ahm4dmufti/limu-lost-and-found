<?php

namespace App\Models;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A lost or found item report.
 *
 * `status` and `received_by` are set by services only, never from request input.
 */
#[Fillable([
    'user_id', 'category_id', 'type', 'description', 'location', 'event_date',
    'photo_path', 'hidden_details', 'status', 'received_by', 'custody_at',
])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'status' => ReportStatus::class,
            'event_date' => 'date',
            'custody_at' => 'datetime',
        ];
    }

    /**
     * The member who filed the report (the loser or the finder).
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The category of the reported item.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The officer who took the found item into custody (FR-10).
     *
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Claims made against this (found) report.
     *
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * Reports that appear in the browse list: open lost items and found items in custody.
     *
     * @param  Builder<Report>  $query
     */
    public function scopeBrowsable(Builder $query): void
    {
        $query->whereIn('status', [ReportStatus::Open, ReportStatus::InCustody]);
    }

    /**
     * Whether the given user filed this report.
     */
    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }
}
