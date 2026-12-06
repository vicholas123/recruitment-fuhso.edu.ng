<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\VacancyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\VacancyRequest;
use App\Models\Department;
use App\Models\Vacancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VacancyController extends Controller
{
    public function index(Request $request): View
    {
        $vacancies = Vacancy::with('department:id,name')
            ->withCount('applications')
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->when($request->string('q')->toString(), fn ($query, $term) => $query->where(
                fn ($query) => $query->where('title', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%"),
            ))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.vacancies.index', ['vacancies' => $vacancies]);
    }

    public function create(): View
    {
        return view('admin.vacancies.form', [
            'vacancy' => new Vacancy(['opens_at' => today(), 'closes_at' => today()->addWeeks(4), 'positions' => 1]),
            'departments' => Department::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(VacancyRequest $request): RedirectResponse
    {
        $vacancy = new Vacancy($request->validated());
        $vacancy->forceFill(['status' => VacancyStatus::Draft, 'created_by' => $request->user()->id])->save();

        return redirect()->route('admin.vacancies.show', $vacancy)->with('success', 'Vacancy saved as draft. Publish it when it is ready to appear on the portal.');
    }

    public function show(Vacancy $vacancy): View
    {
        $statusCounts = $vacancy->applications()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.vacancies.show', [
            'vacancy' => $vacancy->load(['department', 'exams' => fn ($query) => $query->withCount(['questions', 'attempts'])]),
            'statusCounts' => collect(ApplicationStatus::cases())->mapWithKeys(fn ($status) => [$status->value => (int) ($statusCounts[$status->value] ?? 0)]),
        ]);
    }

    public function edit(Vacancy $vacancy): View
    {
        return view('admin.vacancies.form', [
            'vacancy' => $vacancy,
            'departments' => Department::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(VacancyRequest $request, Vacancy $vacancy): RedirectResponse
    {
        $vacancy->update($request->validated());

        return redirect()->route('admin.vacancies.show', $vacancy)->with('success', 'Vacancy updated.');
    }

    public function publish(Vacancy $vacancy): RedirectResponse
    {
        if ($vacancy->closes_at->lt(today())) {
            return back()->with('error', 'The closing date has passed. Change the closing date before publishing.');
        }

        $vacancy->forceFill(['status' => VacancyStatus::Published, 'published_at' => $vacancy->published_at ?? now()])->save();

        return back()->with('success', 'Vacancy published. It now shows on the recruitment portal'.($vacancy->opens_at->isFuture() ? ' from '.$vacancy->opens_at->format('j M Y').'.' : '.'));
    }

    public function close(Vacancy $vacancy): RedirectResponse
    {
        $vacancy->forceFill(['status' => VacancyStatus::Closed])->save();

        return back()->with('success', 'Vacancy closed. It no longer accepts applications.');
    }

    public function destroy(Vacancy $vacancy): RedirectResponse
    {
        if ($vacancy->applications()->exists()) {
            return back()->with('error', 'This vacancy has applications and cannot be deleted. Close it instead.');
        }

        $vacancy->exams()->delete();
        $vacancy->delete();

        return redirect()->route('admin.vacancies.index')->with('success', 'Vacancy deleted.');
    }
}
