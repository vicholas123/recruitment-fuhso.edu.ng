<?php

namespace App\Http\Controllers;

use App\Enums\EmploymentType;
use App\Enums\JobCategory;
use App\Enums\VacancyStatus;
use App\Models\Department;
use App\Models\Vacancy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'integer'],
            'category' => ['nullable', Rule::enum(JobCategory::class)],
            'type' => ['nullable', Rule::enum(EmploymentType::class)],
        ]);

        $vacancies = Vacancy::open()
            ->with('department')
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $query->where(function ($query) use ($term) {
                    $query->where('title', 'like', "%{$term}%")
                        ->orWhere('reference', 'like', "%{$term}%")
                        ->orWhere('summary', 'like', "%{$term}%")
                        ->orWhereRelation('department', 'name', 'like', "%{$term}%");
                });
            })
            ->when($filters['department'] ?? null, fn ($query, $id) => $query->where('department_id', $id))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('employment_type', $type))
            ->orderBy('closes_at')
            ->paginate(10)
            ->withQueryString();

        return view('public.home', [
            'vacancies' => $vacancies,
            'filters' => $filters,
            'departments' => Department::whereHas('vacancies', fn ($query) => $query->open())->orderBy('name')->get(['id', 'name']),
            'openCount' => Vacancy::open()->count(),
            'positionCount' => (int) Vacancy::open()->sum('positions'),
        ]);
    }

    public function show(Vacancy $vacancy): View
    {
        abort_unless($vacancy->isOpen() || $vacancy->status === VacancyStatus::Closed, 404);

        return view('public.vacancy', ['vacancy' => $vacancy->load('department')]);
    }
}
