<?php

namespace App\Models;

use App\Enums\EmploymentType;
use App\Enums\JobCategory;
use App\Enums\VacancyStatus;
use Database\Factories\VacancyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'title', 'department_id', 'department_choices', 'category', 'employment_type', 'grade_level', 'positions',
    'summary', 'description', 'responsibilities', 'requirements', 'how_to_apply',
    'opens_at', 'closes_at',
])]
class Vacancy extends Model
{
    /** @use HasFactory<VacancyFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Vacancy $vacancy): void {
            $vacancy->reference ??= static::nextReference();
            $vacancy->slug ??= Str::slug($vacancy->title).'-'.Str::lower(Str::random(5));
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'department_choices' => 'array',
            'category' => JobCategory::class,
            'employment_type' => EmploymentType::class,
            'status' => VacancyStatus::class,
            'opens_at' => 'date',
            'closes_at' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public static function nextReference(): string
    {
        $prefix = 'FUHSO/REC/'.now()->year.'/';
        $last = static::where('reference', 'like', $prefix.'%')->orderByDesc('reference')->value('reference');
        $next = $last ? ((int) Str::afterLast($last, '/')) + 1 : 1;

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', VacancyStatus::Published)
            ->whereDate('opens_at', '<=', today())
            ->whereDate('closes_at', '>=', today());
    }

    public function isOpen(): bool
    {
        return $this->status === VacancyStatus::Published
            && $this->opens_at->lte(today())
            && $this->closes_at->gte(today());
    }

    public function daysLeft(): int
    {
        return (int) max(0, today()->diffInDays($this->closes_at, false));
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * @return HasMany<Exam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }
}
