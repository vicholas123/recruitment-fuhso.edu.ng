<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\VacancyStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Vacancy;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $statusCounts = Application::toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'openVacancies' => Vacancy::open()->count(),
            'draftVacancies' => Vacancy::where('status', VacancyStatus::Draft)->count(),
            'totalApplications' => (int) $statusCounts->sum(),
            'newApplications' => Application::where('created_at', '>=', now()->subDays(7))->count(),
            'statusCounts' => collect(ApplicationStatus::cases())->mapWithKeys(fn ($status) => [$status->value => (int) ($statusCounts[$status->value] ?? 0)]),
            'closingSoon' => Vacancy::open()->withCount('applications')->whereDate('closes_at', '<=', today()->addDays(7))->orderBy('closes_at')->limit(5)->get(),
            'recentApplications' => Application::with('vacancy:id,title,slug')->latest()->limit(8)->get(),
        ]);
    }
}
