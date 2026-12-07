<?php

namespace App\Models;

use App\Enums\AttemptStatus;
use Database\Factories\ExamAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['exam_id', 'application_id', 'token_hash', 'token_encrypted', 'invited_at', 'opening_reminded_for', 'closing_reminded_for'])]
#[Hidden(['token_hash', 'token_encrypted', 'device_hash'])]
class ExamAttempt extends Model
{
    /** @use HasFactory<ExamAttemptFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttemptStatus::class,
            'question_order' => 'array',
            'token_encrypted' => 'encrypted',
            'invited_at' => 'datetime',
            'opening_reminded_for' => 'datetime',
            'closing_reminded_for' => 'datetime',
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'submitted_at' => 'datetime',
            'proctoring_consented_at' => 'datetime',
            'percentage' => 'decimal:2',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(string $token): ?self
    {
        return static::where('token_hash', static::hashToken($token))->first();
    }

    public function hasTimeLeft(): bool
    {
        return $this->status === AttemptStatus::InProgress && $this->ends_at->isFuture();
    }

    public function secondsLeft(): int
    {
        return (int) max(0, now()->diffInSeconds($this->ends_at, false));
    }

    public function resultIsVisible(): bool
    {
        return $this->status === AttemptStatus::Submitted && $this->exam->show_results;
    }

    public function percentageLabel(): string
    {
        return rtrim(rtrim(number_format((float) $this->percentage, 2), '0'), '.').'%';
    }

    public function passed(): bool
    {
        return $this->percentage !== null && (float) $this->percentage >= $this->exam->pass_mark;
    }

    /**
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * @return HasMany<AttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class);
    }

    /**
     * @return HasMany<AttemptSnapshot, $this>
     */
    public function snapshots(): HasMany
    {
        return $this->hasMany(AttemptSnapshot::class)->orderBy('taken_at');
    }

    /**
     * @return HasMany<AttemptRecording, $this>
     */
    public function recordings(): HasMany
    {
        return $this->hasMany(AttemptRecording::class)->orderBy('recorded_at');
    }

    public function hasCompletedRoomScan(): bool
    {
        return $this->snapshots()->where('kind', 'room_scan')->distinct()->count('label') >= count(AttemptSnapshot::ROOM_SCAN_STEPS);
    }

    /**
     * @return HasMany<AttemptEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(AttemptEvent::class)->orderBy('occurred_at');
    }
}
