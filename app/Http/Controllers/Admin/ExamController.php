<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\AttemptEvent;
use App\Models\AttemptRecording;
use App\Models\AttemptSnapshot;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Vacancy;
use App\Services\CbtService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExamController extends Controller
{
    public function index(): View
    {
        return view('admin.exams.index', [
            'exams' => Exam::with('vacancy:id,title,reference,slug')->withCount(['questions', 'attempts'])->latest()->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.exams.form', [
            'exam' => new Exam([
                'vacancy_id' => $request->integer('vacancy') ?: null,
                'duration_minutes' => 30,
                'pass_mark' => 50,
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'available_from' => today()->addDay()->setTime(9, 0),
                'available_until' => today()->addDay()->setTime(17, 0),
                'instructions' => "1. Ensure you have a stable internet connection before you start.\n2. The timer starts when you click Start and cannot be paused.\n3. Answer every question; there is no negative marking.\n4. Your test is submitted automatically when the time runs out.\n5. Do not refresh or close the page unnecessarily. If you are disconnected, open your link again to continue.",
            ]),
            'vacancies' => Vacancy::orderByDesc('created_at')->get(['id', 'title', 'reference']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $exam = Exam::create($this->validated($request));

        return redirect()->route('admin.exams.show', $exam)->with('success', 'Test created. Add questions, then mark it active.');
    }

    public function show(Exam $exam): View
    {
        $questions = $exam->questions()->with('options')->orderBy('id')->get();
        $sectionOrder = $questions->map(fn ($question) => (string) $question->section)->unique()->values()->flip();

        return view('admin.exams.show', [
            'exam' => $exam->load('vacancy')->loadCount(['questions', 'attempts']),
            'questions' => $questions->sortBy(fn ($question) => $sectionOrder[(string) $question->section])->values(),
        ]);
    }

    public function edit(Exam $exam): View
    {
        return view('admin.exams.form', [
            'exam' => $exam,
            'vacancies' => Vacancy::orderByDesc('created_at')->get(['id', 'title', 'reference']),
        ]);
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $data = $this->validated($request);

        if ($exam->attempts()->where('status', '!=', AttemptStatus::Invited)->exists() && (int) $data['vacancy_id'] !== $exam->vacancy_id) {
            return back()->withInput()->with('error', 'Candidates have already sat this test, so its vacancy cannot be changed.');
        }

        $exam->update($data);

        return redirect()->route('admin.exams.show', $exam)->with('success', 'Test updated.');
    }

    public function destroy(Exam $exam): RedirectResponse
    {
        if ($exam->attempts()->exists()) {
            return back()->with('error', 'Candidates have been invited to this test, so it cannot be deleted. Mark it inactive instead.');
        }

        $exam->delete();

        return redirect()->route('admin.exams.index')->with('success', 'Test deleted.');
    }

    public function results(Exam $exam): View
    {
        return view('admin.exams.results', [
            'exam' => $exam->load('vacancy'),
            'attempts' => $exam->attempts()->with('application:id,application_number,title,surname,first_name,email,status')
                ->withCount([
                    'snapshots' => fn ($query) => $query->where('kind', 'periodic'),
                    'snapshots as flagged_snapshots_count' => fn ($query) => $query->where('kind', 'periodic')->where(fn ($query) => $query->where('face_count', 0)->orWhere('face_count', '>', 1)->orWhere('looking_away', true)),
                    'events as warning_events_count' => fn ($query) => $query->whereIn('type', AttemptEvent::WARNINGS),
                    'recordings',
                ])
                ->orderByRaw('percentage is null')->orderByDesc('percentage')->paginate(50),
        ]);
    }

    public function toggleResults(Exam $exam): RedirectResponse
    {
        $exam->update(['show_results' => ! $exam->show_results]);

        return back()->with('success', $exam->show_results
            ? 'Results are now shown to candidates as soon as they submit and on their status page.'
            : 'Results are now hidden from candidates.');
    }

    public function proctoring(ExamAttempt $attempt): View
    {
        return view('admin.exams.proctoring', [
            'attempt' => $attempt->load(['exam.vacancy', 'application', 'snapshots', 'events', 'recordings']),
        ]);
    }

    public function snapshot(AttemptSnapshot $snapshot): StreamedResponse
    {
        abort_unless(Storage::exists($snapshot->path), 404, 'This photo has been deleted under the retention policy.');

        return Storage::response($snapshot->path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    public function recording(AttemptRecording $recording): StreamedResponse
    {
        abort_unless(Storage::exists($recording->path), 404, 'This clip has been deleted under the retention policy.');

        return Storage::response($recording->path, null, ['Content-Type' => $recording->mime_type, 'Cache-Control' => 'private, max-age=3600']);
    }

    public function resetDevice(ExamAttempt $attempt, CbtService $cbt): RedirectResponse
    {
        if ($attempt->status !== AttemptStatus::InProgress) {
            return back()->with('error', 'Only a test in progress can be moved to another device.');
        }

        $cbt->resetDevice($attempt);

        return back()->with('success', 'Device unlocked. The candidate can continue on the next device that opens their link. The timer was not changed.');
    }

    public function exportResults(Exam $exam): StreamedResponse
    {
        $attempts = $exam->attempts()->with(['application', 'answers.option'])->orderByDesc('percentage');
        $questions = $exam->questions()->get(['id', 'section', 'mark'])->keyBy('id');
        $sections = $questions->pluck('section')->filter()->unique()->values();

        return response()->streamDownload(function () use ($attempts, $exam, $questions, $sections) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Application No.', 'Name', 'Email', 'Phone', 'Status', 'Started', 'Submitted', 'Score', 'Total', 'Percentage', 'Result',
                ...$sections->map(fn ($section) => $section.' (score/total)'),
            ]);

            $attempts->lazy()->each(function ($attempt) use ($out, $exam, $questions, $sections) {
                $asked = $questions->only($attempt->question_order ?? []);
                $correct = $attempt->answers->filter(fn ($answer) => $answer->option?->is_correct)->pluck('question_id');

                fputcsv($out, [
                    $attempt->application->application_number, $attempt->application->fullName(), $attempt->application->email,
                    $attempt->application->phone, $attempt->status->label(), $attempt->started_at?->format('Y-m-d H:i'),
                    $attempt->submitted_at?->format('Y-m-d H:i'), $attempt->score, $attempt->total_marks, $attempt->percentage,
                    $attempt->percentage === null ? '' : ((float) $attempt->percentage >= $exam->pass_mark ? 'Pass' : 'Fail'),
                    ...$sections->map(function ($section) use ($asked, $correct, $attempt) {
                        $inSection = $asked->where('section', $section);

                        return $attempt->submitted_at
                            ? $inSection->whereIn('id', $correct)->sum('mark').'/'.$inSection->sum('mark')
                            : '';
                    }),
                ]);
            });

            fclose($out);
        }, 'cbt-results-'.$exam->id.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'vacancy_id' => ['required', 'exists:vacancies,id'],
            'title' => ['required', 'string', 'max:150'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'questions_per_candidate' => ['nullable', 'integer', 'min:1', 'max:500'],
            'pass_mark' => ['required', 'integer', 'min:0', 'max:100'],
            'available_from' => ['required', 'date'],
            'available_until' => ['required', 'date', 'after:available_from'],
        ]);

        $closes = Carbon::parse($data['available_until']);

        if ($request->boolean('is_active') && $closes->lt(now()->addMinutes((int) $data['duration_minutes']))) {
            throw ValidationException::withMessages([
                'available_until' => $closes->isPast()
                    ? 'The closing time '.$closes->format('j M Y, g:i a').' has already passed. Set a later closing time, or untick Active.'
                    : 'An active test must stay open for at least its duration ('.$data['duration_minutes'].' minutes) from now. Set Closes to '.now()->addMinutes((int) $data['duration_minutes'])->format('j M Y, g:i a').' or later.',
            ]);
        }

        return [
            ...$data,
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'require_camera' => $request->boolean('require_camera'),
            'monitor_noise' => $request->boolean('monitor_noise'),
            'block_second_screen' => $request->boolean('block_second_screen'),
            'is_active' => $request->boolean('is_active'),
            'show_results' => $request->boolean('show_results'),
        ];
    }
}
