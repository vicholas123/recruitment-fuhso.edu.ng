<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Mail\ApplicantNotice;
use App\Models\Application;
use App\Models\Exam;
use App\Models\Vacancy;
use App\Services\ApplicationDeleter;
use App\Services\CbtService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $vacancy = Vacancy::find($request->integer('vacancy'));

        return view('admin.applications.index', [
            'applications' => $this->filtered($request)->with('vacancy:id,title,slug,reference')->latest()->paginate(30)->withQueryString(),
            'vacancies' => Vacancy::orderByDesc('created_at')->get(['id', 'title', 'reference']),
            'vacancy' => $vacancy,
            'exams' => $vacancy ? $vacancy->exams()->orderByDesc('id')->get(['id', 'title', 'available_from', 'available_until']) : collect(),
        ]);
    }

    public function show(Application $application): View
    {
        return view('admin.applications.show', [
            'application' => $application->load(['vacancy.department', 'messages.sender', 'attempts.exam']),
            'exams' => $application->vacancy->exams()->orderByDesc('id')->get(['id', 'title']),
        ]);
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(fn ($status) => $status->value, ApplicationStatus::manual()))],
            'admin_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $application->forceFill(['admin_note' => $data['admin_note'] ?? null])->save();

        if ($application->status->value !== $data['status']) {
            $application->moveTo(ApplicationStatus::from($data['status']));
        }

        return back()->with('success', 'Application updated. The applicant has not been emailed; use "Send notification" to inform them.');
    }

    public function notify(Request $request, CbtService $cbt): RedirectResponse
    {
        $data = $request->validate([
            'application_ids' => ['required', 'array', 'min:1'],
            'application_ids.*' => ['integer', 'exists:applications,id'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
            'status' => ['nullable', Rule::in(array_map(fn ($status) => $status->value, ApplicationStatus::manual()))],
            'exam_id' => ['nullable', 'integer', 'exists:exams,id'],
        ], ['application_ids.required' => 'Select at least one applicant.']);

        $exam = isset($data['exam_id']) ? Exam::find($data['exam_id']) : null;
        $applications = Application::with('vacancy')->whereIn('id', $data['application_ids'])->get();
        $sent = 0;
        $skipped = [];

        foreach ($applications as $application) {
            if ($exam && $exam->vacancy_id !== $application->vacancy_id) {
                $skipped[] = $application->application_number.' (test is for another vacancy)';

                continue;
            }

            try {
                DB::transaction(function () use ($application, $data, $exam, $cbt, $request) {
                    $cbtLink = null;

                    if ($exam) {
                        $cbtLink = route('cbt.welcome', $cbt->invite($exam, $application));
                    } elseif (! empty($data['status'])) {
                        $application->moveTo(ApplicationStatus::from($data['status']));
                    }

                    $application->messages()->create([
                        'sent_by' => $request->user()->id,
                        'subject' => $data['subject'],
                        'body' => $data['body'],
                        'status_set' => $application->status,
                        'emailed_at' => now(),
                    ]);

                    Mail::to($application->email)->queue(new ApplicantNotice($application, $data['subject'], $data['body'], $cbtLink, $exam));
                });
                $sent++;
            } catch (\LogicException $exception) {
                $skipped[] = $application->application_number.' ('.$exception->getMessage().')';
            }
        }

        $message = "Notification sent to {$sent} applicant(s).";

        return back()
            ->with('success', $message)
            ->with('error', $skipped ? 'Not sent to: '.implode('; ', $skipped) : null);
    }

    public function destroy(Application $application, ApplicationDeleter $deleter): RedirectResponse
    {
        $vacancyId = $application->vacancy_id;
        $deleter->delete($application);

        return redirect()->route('admin.applications.index', ['vacancy' => $vacancyId])
            ->with('success', "Application {$application->application_number} deleted.");
    }

    public function destroyMany(Request $request, ApplicationDeleter $deleter): RedirectResponse
    {
        $data = $request->validate([
            'application_ids' => ['required', 'array', 'min:1'],
            'application_ids.*' => ['integer', 'exists:applications,id'],
        ], ['application_ids.required' => 'Select at least one applicant to delete.']);

        $applications = Application::whereIn('id', $data['application_ids'])->get();
        $applications->each(fn (Application $application) => $deleter->delete($application));

        return back()->with('success', "{$applications->count()} application(s) deleted.");
    }

    public function document(Application $application, string $document): StreamedResponse
    {
        $path = match ($document) {
            'cv' => $application->cv_path,
            'credentials' => $application->credentials_path,
            'photo' => $application->photo_path,
        };

        abort_unless(Storage::exists($path), 404, 'The file could not be found.');

        $name = str($application->application_number.'-'.$document)->slug().'.'.pathinfo($path, PATHINFO_EXTENSION);

        return Storage::response($path, $name, ['Content-Disposition' => 'inline; filename="'.$name.'"']);
    }

    public function export(Request $request): StreamedResponse
    {
        $applications = $this->filtered($request)->with('vacancy:id,title,reference')->oldest();

        return response()->streamDownload(function () use ($applications) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Application No.', 'Vacancy', 'Reference', 'Department Applied', 'Title', 'Surname', 'First Name', 'Other Names', 'Email', 'Phone', 'Gender', 'Date of Birth', 'State', 'LGA', 'Qualification', 'Discipline', 'Institution', 'Graduation Year', 'Experience (yrs)', 'Current Employer', 'Status', 'CBT Score (%)', 'Applied On']);

            $applications->lazy()->each(function (Application $application) use ($out) {
                fputcsv($out, [
                    $application->application_number, $application->vacancy->title, $application->vacancy->reference, $application->department_applied,
                    $application->title, $application->surname, $application->first_name, $application->other_names,
                    $application->email, $application->phone, ucfirst($application->gender), $application->date_of_birth->format('Y-m-d'),
                    $application->state_of_origin, $application->lga, $application->highest_qualification, $application->discipline,
                    $application->institution, $application->graduation_year, $application->years_of_experience,
                    $application->current_employer, $application->status->label(), $application->cbt_score,
                    $application->created_at->format('Y-m-d H:i'),
                ]);
            });

            fclose($out);
        }, 'applications-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return Builder<Application>
     */
    private function filtered(Request $request): Builder
    {
        return Application::query()
            ->when($request->integer('vacancy'), fn ($query, $id) => $query->where('vacancy_id', $id))
            ->when($request->string('status')->toString(), fn ($query, $status) => $query->where('status', $status))
            ->when($request->string('q')->toString(), function ($query, string $term) {
                $query->where(function ($query) use ($term) {
                    foreach (preg_split('/\s+/', trim($term)) as $word) {
                        $query->where(fn ($query) => $query
                            ->where('surname', 'like', "%{$word}%")
                            ->orWhere('first_name', 'like', "%{$word}%")
                            ->orWhere('other_names', 'like', "%{$word}%")
                            ->orWhere('email', 'like', "%{$word}%")
                            ->orWhere('phone', 'like', "%{$word}%")
                            ->orWhere('application_number', 'like', "%{$word}%")
                            ->orWhere('department_applied', 'like', "%{$word}%"));
                    }
                });
            });
    }
}
