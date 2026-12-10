<?php

namespace Database\Seeders;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@bayanalert.test'],
            [
                'name' => 'BayanAlert Admin', 'phone' => null, 'password' => 'AdminBA123', 'role' => 'admin',
                'security_question' => 'favorite_cartoon', 'security_answer' => 'Regular Show',
            ]
        );
        $resident = User::updateOrCreate(
            ['email' => 'resident@bayanalert.test'],
            [
                'name' => 'Juan Dela Cruz', 'phone' => null, 'password' => 'ResidentBA123', 'role' => 'resident',
                'security_question' => 'favorite_cartoon', 'security_answer' => 'Regular Show',
            ]
        );
        User::updateOrCreate(
            ['email' => 'johndoe@gmail.com'],
            [
                'name' => 'John Admin', 'phone' => null, 'password' => 'JaneDoe12', 'role' => 'admin',
                'security_question' => 'elementary_school', 'security_answer' => 'Talon Elementary School',
            ]
        );

        $examples = [
            [
                'reference_code' => 'BA-2026-0001',
                'type' => 'complaint',
                'category' => 'Drainage & Flooding',
                'subject' => 'Overflowing drainage along Purok 3',
                'description' => 'Water backs up after heavy rain near the covered court. Please inspect the drainage inlet.',
                'purok' => 'Purok 3',
                'landmark' => 'Near the covered court',
                'priority' => ReportPriority::Medium->value,
                'status' => ReportStatus::InProgress->value,
            ],
            [
                'reference_code' => 'BA-2026-0002',
                'type' => 'complaint',
                'category' => 'Street Lighting',
                'subject' => 'Streetlight is out on the main road',
                'description' => 'The light has been off for several evenings, leaving the road very dark.',
                'purok' => 'Purok 4',
                'landmark' => 'Near the basketball court',
                'priority' => ReportPriority::Low->value,
                'status' => ReportStatus::AwaitingReview->value,
            ],
            [
                'reference_code' => 'BA-2026-0003',
                'type' => 'complaint',
                'category' => 'Fire & Natural Hazards',
                'subject' => 'Flooding reported after heavy rain',
                'description' => 'Water is rising near several homes. Please check the area and coordinate a response.',
                'purok' => 'Purok 2',
                'landmark' => null,
                'priority' => ReportPriority::Urgent->value,
                'status' => ReportStatus::AwaitingReview->value,
            ],
        ];

        foreach ($examples as $attributes) {
            $report = Report::updateOrCreate(
                ['reference_code' => $attributes['reference_code']],
                [...$attributes, 'user_id' => $resident->id, 'barangay' => 'Talon', 'municipality' => 'Amadeo, Cavite', 'is_anonymous' => false, 'wants_sms_updates' => false]
            );

            $report->updates()->firstOrCreate(
                ['status' => $report->status->value],
                ['user_id' => $admin->id, 'note' => 'Report received by barangay staff.']
            );
        }
    }
}
