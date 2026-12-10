<?php

namespace App\Enums;

enum ReportPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case Urgent = 'urgent';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badgeClass(): string
    {
        return 'priority-'.$this->value;
    }

    public function rank(): int
    {
        return match ($this) {
            self::Urgent => 0,
            self::Medium => 1,
            self::Low => 2,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
