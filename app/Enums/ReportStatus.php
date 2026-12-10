<?php

namespace App\Enums;

enum ReportStatus: string
{
    case AwaitingReview = 'awaiting_review';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingReview => 'Awaiting review',
            self::InProgress => 'In progress',
            self::Resolved => 'Resolved',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return 'status-'.str_replace('_', '-', $this->value);
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::AwaitingReview, self::InProgress], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return list<string> */
    public static function openValues(): array
    {
        return [self::AwaitingReview->value, self::InProgress->value];
    }
}
