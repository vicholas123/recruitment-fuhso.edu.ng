<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CandidateInvitation;
use App\Models\Exam;
use App\Models\Vacancy;
use App\Services\CandidateInviter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvitationController extends Controller
{
    public function index(): View
    {
        return view('admin.invitations.index', [
            'vacancies' => Vacancy::orderBy('title')->get()->filter->isOpen()->values(),
            'exams' => Exam::with('vacancy:id,title,reference')->latest()->get(),
            'invitations' => CandidateInvitation::with(['vacancy:id,title,reference', 'exam:id,title', 'application:id,application_number,status', 'inviter:id,name'])
                ->latest('id')->paginate(50),
        ]);
    }

    public function store(Request $request, CandidateInviter $inviter): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([CandidateInvitation::APPLY, CandidateInvitation::CBT])],
            'vacancy_id' => ['exclude_unless:type,'.CandidateInvitation::APPLY, 'required', 'integer', 'exists:vacancies,id'],
            'exam_id' => ['exclude_unless:type,'.CandidateInvitation::CBT, 'required', 'integer', 'exists:exams,id'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
        ], [
            'vacancy_id.required' => 'Choose the vacancy to invite candidates to.',
            'exam_id.required' => 'Choose the CBT test to invite candidates to.',
            'file.required' => 'Choose the CSV file with the candidates.',
        ]);

        if ($data['type'] === CandidateInvitation::APPLY && ! Vacancy::find($data['vacancy_id'])->isOpen()) {
            return back()->withInput()->with('error', 'That vacancy is not open for applications. Publish it and check its opening and closing dates first.');
        }

        ['rows' => $rows, 'errors' => $errors] = $inviter->parse($request->file('file')->getRealPath());

        if ($rows === [] && $errors === []) {
            return back()->withInput()->with('error', 'The file has no candidates in it.');
        }

        $result = $data['type'] === CandidateInvitation::APPLY
            ? $inviter->inviteToApply(Vacancy::find($data['vacancy_id']), $rows, $request->user(), $data['subject'], $data['body'])
            : $inviter->inviteToTest(Exam::find($data['exam_id']), $rows, $request->user(), $data['subject'], $data['body']);

        $problems = [...$errors, ...$result['skipped']];

        return redirect()->route('admin.invitations.index')
            ->with('success', "Invitation sent to {$result['sent']} candidate(s).")
            ->with('error', $problems ? count($problems).' row(s) not sent. '.implode('; ', $problems).'.' : null);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, CandidateInviter::COLUMNS);
            foreach ([
                ['Dr', 'Okafor', 'Chinedu', 'Emeka', 'chinedu.okafor@example.com', '08031234567'],
                ['Mrs', 'Adebayo', 'Funmilayo', '', 'funmi.adebayo@example.com', '08059876543'],
                ['Mr', 'Ochai', 'Samuel', 'Ojonugwa', 'samuel.ochai@example.com', '07061112233'],
            ] as $example) {
                fputcsv($out, $example);
            }
            fclose($out);
        }, 'candidate-invitations-example.csv', ['Content-Type' => 'text/csv']);
    }
}
