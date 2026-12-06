<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['exam_attempt_id', 'type', 'detail', 'occurred_at'])]
class AttemptEvent extends Model
{
    public const WARNINGS = ['camera_lost', 'second_screen', 'noise', 'speech', 'looking_away'];

    public const TYPES = [
        'camera_lost' => 'Camera stopped or was blocked',
        'camera_restored' => 'Camera restored',
        'second_screen' => 'Second screen connected',
        'second_screen_removed' => 'Second screen disconnected',
        'noise' => 'Noise detected',
        'speech' => 'Talking detected',
        'looking_away' => 'Looked away from the screen',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function label(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function isWarning(): bool
    {
        return in_array($this->type, self::WARNINGS, true);
    }

    /**
     * @return BelongsTo<ExamAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }
}
