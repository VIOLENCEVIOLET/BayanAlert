<?php

namespace App\Models;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_code', 'user_id', 'type', 'category', 'subject', 'description',
        'barangay', 'municipality', 'purok', 'landmark', 'priority', 'status',
        'cancelled_by_resident', 'is_anonymous', 'wants_sms_updates',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReportStatus::class,
            'priority' => ReportPriority::class,
            'is_anonymous' => 'boolean',
            'wants_sms_updates' => 'boolean',
            'cancelled_by_resident' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ReportPhoto::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ReportUpdate::class)->latest();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ReportMessage::class)->oldest();
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status->label();
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'disaster' ? 'Disaster' : 'Complaint';
    }

    public function isAwaitingReviewTooLong(int $days): bool
    {
        return $this->status === ReportStatus::AwaitingReview
            && $this->created_at->lte(now()->subDays($days));
    }

    /**
     * Age indicator for open reports: fresh (blue), warning (yellow) or stale (red).
     */
    public function ageTier(): ?string
    {
        if (! $this->status->isOpen()) {
            return null;
        }

        $days = (int) $this->created_at->diffInDays(now());

        return match (true) {
            $days <= 7 => 'fresh',
            $days <= 14 => 'warning',
            default => 'stale',
        };
    }

    public function ageLabel(): string
    {
        return match ($this->ageTier()) {
            'fresh' => 'Filed within the last week',
            'warning' => 'Filed 1–2 weeks ago',
            'stale' => 'Filed over 2 weeks ago',
            default => 'No age flag',
        };
    }

    public function scopeFiltered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when(($filters['case_group'] ?? null) === 'in_progress', fn (Builder $q) => $q->whereIn('status', ReportStatus::openValues()))
            ->when(($filters['case_group'] ?? null) === 'completed', fn (Builder $q) => $q->where('status', ReportStatus::Resolved->value))
            ->when(($filters['case_group'] ?? null) === 'cancelled_by_user', fn (Builder $q) => $q->where('status', ReportStatus::Cancelled->value)->where('cancelled_by_resident', true))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['search'] ?? null, function (Builder $q, string $search) {
                $search = trim($search);

                $q->where(function (Builder $inner) use ($search) {
                    $inner->where('reference_code', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('purok', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                });
            });
    }

    public function scopeSorted(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'newest' => $query->latest('created_at'),
            'oldest' => $query->oldest('created_at'),
            'priority' => $query->orderByRaw(
                "CASE priority WHEN 'urgent' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END"
            )->latest('created_at'),
            default => $query->orderByRaw(
                "CASE
                    WHEN status IN ('awaiting_review', 'in_progress') AND priority = 'urgent' THEN 0
                    WHEN status IN ('awaiting_review', 'in_progress') AND created_at <= ? THEN 1
                    ELSE 2
                END ASC, created_at DESC",
                [now()->subDays(15)]
            ),
        };
    }

    public function scopeNeedsAttention(Builder $query, ?Carbon $now = null): Builder
    {
        $now ??= now();
        $staleDays = (int) config('bayanalert.attention_days', 3);

        return $query->where(function (Builder $q) use ($now, $staleDays) {
            $q->where(function (Builder $urgent) {
                $urgent->where('priority', ReportPriority::Urgent->value)
                    ->whereIn('status', ReportStatus::openValues());
            })->orWhere(function (Builder $stale) use ($now, $staleDays) {
                $stale->where('status', ReportStatus::AwaitingReview->value)
                    ->where('created_at', '<=', $now->copy()->subDays($staleDays));
            });
        });
    }
}
