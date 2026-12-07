<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'vacancy_id', 'department_applied', 'title', 'surname', 'first_name', 'other_names', 'email', 'phone', 'gender',
    'date_of_birth', 'marital_status', 'nationality', 'state_of_origin', 'lga', 'address',
    'highest_qualification', 'discipline', 'institution', 'graduation_year', 'years_of_experience',
    'current_employer', 'current_position', 'professional_body', 'cover_letter',
    'cv_path', 'credentials_path', 'photo_path', 'source',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Application $application): void {
            $application->forceFill([
                'application_number' => 'FUHSO-REC-'.$application->created_at->format('y').'-'.str_pad((string) $application->id, 5, '0', STR_PAD_LEFT),
            ])->saveQuietly();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'date_of_birth' => 'date',
            'status_changed_at' => 'datetime',
            'cbt_score' => 'decimal:2',
        ];
    }

    public const SOURCE_APPLIED = 'applied';

    public const SOURCE_INVITED = 'invited';

    public function wasInvitedDirectly(): bool
    {
        return $this->source === self::SOURCE_INVITED;
    }

    public function fullName(): string
    {
        return trim("{$this->title} {$this->surname}, {$this->first_name} {$this->other_names}");
    }

    public function moveTo(ApplicationStatus $status): void
    {
        $this->forceFill(['status' => $status, 'status_changed_at' => now()])->save();
    }

    /**
     * @return BelongsTo<Vacancy, $this>
     */
    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    /**
     * @return HasMany<ApplicationMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ApplicationMessage::class)->latest();
    }

    /**
     * @return HasMany<ExamAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}
