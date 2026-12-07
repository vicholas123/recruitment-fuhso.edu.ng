<?php

namespace App\Models;

use Database\Factories\ExamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'vacancy_id', 'title', 'instructions', 'duration_minutes', 'questions_per_candidate', 'pass_mark',
    'shuffle_questions', 'shuffle_options', 'require_camera', 'monitor_noise', 'block_second_screen',
    'available_from', 'available_until', 'is_active', 'show_results',
])]
class Exam extends Model
{
    /** @use HasFactory<ExamFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'require_camera' => 'boolean',
            'monitor_noise' => 'boolean',
            'block_second_screen' => 'boolean',
            'is_active' => 'boolean',
            'show_results' => 'boolean',
            'available_from' => 'datetime',
            'available_until' => 'datetime',
        ];
    }

    public function isProctored(): bool
    {
        return $this->require_camera || $this->monitor_noise || $this->block_second_screen;
    }

    public function isAvailableNow(): bool
    {
        return $this->is_active && now()->between($this->available_from, $this->available_until);
    }

    public function questionCount(): int
    {
        $bank = $this->questions_count ?? $this->questions()->count();

        return $this->questions_per_candidate ? min($this->questions_per_candidate, $bank) : $bank;
    }

    /**
     * @return BelongsTo<Vacancy, $this>
     */
    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
    }

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /**
     * @return HasMany<ExamAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }
}
