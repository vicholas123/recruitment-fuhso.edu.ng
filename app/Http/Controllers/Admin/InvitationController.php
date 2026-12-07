<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CandidateInvitation;
use App\Models\Exam;
use App\Models\Vacancy;
use App\Services\CandidateInviter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvitationController extends Controller
{
    public function index(): View
    {
        return view('admin.invitations.index', [
            'vacancies' => Vacancy::orderBy('reference')->get()->filter->isOpen()->values(),
            'references' => Vacancy::with(['exams' => fn ($query) => $query->where('available_until', '>', now())->orderBy('available_from')])
                ->orderBy('reference')->get()
                ->filter(fn (Vacancy $vacancy) => $vacancy->isOpen() || $vacancy->exams->isNotEmpty())->values(),
            'exams' => Exam::with('vacancy:id,title,reference')->latest()->get(),
            'invitations' => CandidateInvitation::with(['vacancy:id,title,reference', 'exam:id,title', 'application:id,application_number,status', 'inviter:id,name'])
                ->latest('id')->paginate(50),
        ]);
    }

    public function store(Request $request, CandidateInviter $inviter): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([CandidateInvitation::APPLY, CandidateInvitation::CBT])],
            'vacancy_id' => ['exclude_unless:type,'.CandidateInvitation::APPLY, 'nullable', 'integer', 'exists:vacancies,id'],
            'exam_id' => ['exclude_unless:type,'.CandidateInvitation::CBT, 'nullable', 'integer', 'exists:exams,id'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
        ], [
            'file.required' => 'Choose the CSV file with the candidates.',
        ]);

        $defaultVacancy = isset($data['vacancy_id']) ? Vacancy::find($data['vacancy_id']) : null;
        $defaultExam = isset($data['exam_id']) ? Exam::with('vacancy')->find($data['exam_id']) : null;

        if ($defaultVacancy && ! $defaultVacancy->isOpen()) {
            return back()->withInput()->with('error', 'The default vacancy is not open for applications. Publish it and check its opening and closing dates first.');
        }

        ['rows' => $rows, 'errors' => $errors] = $inviter->parse($request->file('file')->getRealPath());

        if ($rows === [] && $errors === []) {
            return back()->withInput()->with('error', 'The file has no candidates in it.');
        }

        $result = $data['type'] === CandidateInvitation::APPLY
            ? $inviter->inviteToApply($defaultVacancy, $rows, $request->user(), $data['subject'], $data['body'])
            : $inviter->inviteToTest($defaultExam, $rows, $request->user(), $data['subject'], $data['body']);

        $problems = [...$errors, ...$result['skipped']];

        return redirect()->route('admin.invitations.index')
            ->with('success', "Invitation sent to {$result['sent']} candidate(s).")
            ->with('error', $problems ? count($problems).' row(s) not sent. '.implode('; ', $problems).'.' : null);
    }

    public function template(): StreamedResponse
    {
        $vacancies = Vacancy::orderBy('reference')->get()->filter->isOpen()->values();
        $people = [
            ['Dr', 'Okafor', 'Chinedu', 'Emeka', 'chinedu.okafor@example.com', '08031234567'],
            ['Mrs', 'Adebayo', 'Funmilayo', '', 'funmi.adebayo@example.com', '08059876543'],
            ['Mr', 'Ochai', 'Samuel', 'Ojonugwa', 'samuel.ochai@example.com', '07061112233'],
        ];

        return response()->streamDownload(function () use ($vacancies, $people) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, CandidateInviter::COLUMNS);
            foreach ($people as $index => $person) {
                $vacancy = $vacancies->isEmpty() ? null : $vacancies[$index % $vacancies->count()];
                $department = $vacancy?->department_choices ? Str::before($vacancy->department_choices[0], ' (') : '';
                fputcsv($out, [...$person, $vacancy->reference ?? 'FUHSO/REC/2026/00'.($index + 1), $department, '']);
            }
            fclose($out);
        }, 'candidate-invitations-example.csv', ['Content-Type' => 'text/csv']);
    }
}
