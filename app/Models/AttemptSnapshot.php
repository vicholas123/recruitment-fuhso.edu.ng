<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['exam_attempt_id', 'kind', 'label', 'path', 'face_count', 'looking_away', 'taken_at'])]
class AttemptSnapshot extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
            'looking_away' => 'boolean',
        ];
    }

    public const ROOM_SCAN_STEPS = [
        'left' => 'Room: to your left',
        'behind' => 'Room: behind your screen',
        'right' => 'Room: to your right',
        'ears' => 'Both ears (no earpiece)',
    ];

    public function flag(): ?string
    {
        if ($this->kind === 'room_scan') {
            return null;
        }

        return match (true) {
            $this->face_count === 0 => 'No face visible',
            $this->face_count !== null && $this->face_count > 1 => 'More than one face',
            $this->looking_away === true => 'Looking away',
            default => null,
        };
    }

    /**
     * @return BelongsTo<ExamAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }
}
