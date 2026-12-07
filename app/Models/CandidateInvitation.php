<?php

namespace App\Models;

use Database\Factories\CandidateInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type', 'vacancy_id', 'exam_id', 'application_id', 'invited_by',
    'title', 'surname', 'first_name', 'other_names', 'email', 'phone', 'department', 'token_hash',
])]
#[Hidden(['token_hash'])]
class CandidateInvitation extends Model
{
    /** @use HasFactory<CandidateInvitationFactory> */
    use HasFactory;

    public const APPLY = 'apply';

    public const CBT = 'cbt';

    public static function findForVacancy(?string $token, Vacancy $vacancy): ?self
    {
        if (blank($token)) {
            return null;
        }

        return static::where('type', self::APPLY)
            ->where('vacancy_id', $vacancy->id)
            ->where('token_hash', ExamAttempt::hashToken($token))
            ->first();
    }

    public function fullName(): string
    {
        return trim("{$this->surname}, {$this->first_name} {$this->other_names}");
    }

    /**
     * @return BelongsTo<Vacancy, $this>
     */
    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(Vacancy::class);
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
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
