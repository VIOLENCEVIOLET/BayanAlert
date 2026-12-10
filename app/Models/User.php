<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'phone', 'address', 'valid_id_photo_path', 'avatar_path', 'role', 'account_status', 'password',
        'security_question', 'security_answer',
        'default_is_anonymous', 'default_wants_sms_updates', 'notify_status_changes', 'notify_replies',
    ];

    protected $hidden = ['password', 'remember_token', 'address', 'valid_id_photo_path', 'security_answer'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'default_is_anonymous' => 'boolean',
            'default_wants_sms_updates' => 'boolean',
            'notify_status_changes' => 'boolean',
            'notify_replies' => 'boolean',
        ];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function reportUpdates(): HasMany
    {
        return $this->hasMany(ReportUpdate::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ReportMessage::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isApproved(): bool
    {
        return $this->account_status === 'approved';
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->where('role', 'admin');
    }

    public function scopePendingApproval(Builder $query): Builder
    {
        return $query->where('account_status', 'pending');
    }

    /**
     * Normalize a security answer so casing, spacing and punctuation do not matter.
     */
    public static function normalizeSecurityAnswer(string $answer): string
    {
        $answer = Str::lower(trim($answer));
        $answer = preg_replace('/[^a-z0-9\s]/u', '', $answer) ?? $answer;

        return trim(preg_replace('/\s+/', ' ', $answer) ?? $answer);
    }

    public function setSecurityAnswerAttribute(?string $value): void
    {
        $this->attributes['security_answer'] = blank($value)
            ? null
            : Hash::make(self::normalizeSecurityAnswer($value));
    }

    public function hasSecurityAnswer(string $answer): bool
    {
        return $this->security_answer !== null
            && Hash::check(self::normalizeSecurityAnswer($answer), $this->security_answer);
    }

    public function securityQuestionText(): ?string
    {
        return $this->security_question
            ? config('bayanalert.security_questions.'.$this->security_question)
            : null;
    }
}
