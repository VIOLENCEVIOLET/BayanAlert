<?php

namespace Database\Factories;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    protected $model = Report::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference_code' => 'BA-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
            'user_id' => User::factory(),
            'type' => 'complaint',
            'category' => 'Street Lighting',
            'subject' => 'Streetlight not working',
            'description' => fake()->sentence(12),
            'barangay' => 'Talon',
            'municipality' => 'Amadeo, Cavite',
            'purok' => 'Purok '.fake()->numberBetween(1, 7),
            'landmark' => null,
            'priority' => ReportPriority::Medium,
            'status' => ReportStatus::AwaitingReview,
            'cancelled_by_resident' => false,
            'is_anonymous' => false,
            'wants_sms_updates' => false,
        ];
    }

    public function urgent(): static
    {
        return $this->state(['priority' => ReportPriority::Urgent]);
    }

    public function resolved(): static
    {
        return $this->state(['status' => ReportStatus::Resolved]);
    }

    public function cancelledByResident(): static
    {
        return $this->state(['status' => ReportStatus::Cancelled, 'cancelled_by_resident' => true]);
    }
}
