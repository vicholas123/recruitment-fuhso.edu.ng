<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionController extends Controller
{
    private const LETTERS = ['A', 'B', 'C', 'D', 'E'];

    public function store(Request $request, Exam $exam): RedirectResponse
    {
        if ($response = $this->refuseIfStarted($exam)) {
            return $response;
        }

        $data = $this->validated($request);

        DB::transaction(fn () => $this->save($exam->questions()->make(), $data));

        return back()->with('success', 'Question added.');
    }

    public function edit(Question $question): View
    {
        return view('admin.exams.question-edit', ['question' => $question->load(['options', 'exam'])]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        if ($response = $this->refuseIfStarted($question->exam)) {
            return $response;
        }

        $data = $this->validated($request);

        DB::transaction(function () use ($question, $data) {
            $question->options()->delete();
            $this->save($question, $data);
        });

        return redirect()->route('admin.exams.show', $question->exam_id)->with('success', 'Question updated.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        if ($response = $this->refuseIfStarted($question->exam)) {
            return $response;
        }

        $question->delete();

        return back()->with('success', 'Question deleted.');
    }

    public function import(Request $request, Exam $exam): RedirectResponse
    {
        if ($response = $this->refuseIfStarted($exam)) {
            return $response;
        }

        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($cell) => strtolower(trim((string) $cell, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($handle) ?: []);
        $rows = [];
        $errors = [];
        $line = 1;

        if (! in_array('question', $header, true) || ! in_array('answer', $header, true)) {
            return back()->with('error', 'The file must have the columns from the template: question, option_a ... option_e, answer, mark.');
        }

        while (($cells = fgetcsv($handle)) !== false) {
            $line++;

            if (count(array_filter($cells, fn ($cell) => trim((string) $cell) !== '')) === 0) {
                continue;
            }

            $row = array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), ''));
            $options = [];

            foreach (self::LETTERS as $letter) {
                $value = trim($row['option_'.strtolower($letter)] ?? '');

                if ($value !== '') {
                    $options[$letter] = $value;
                }
            }

            $answer = strtoupper(trim($row['answer'] ?? ''));

            if (trim($row['question'] ?? '') === '' || count($options) < 2 || ! isset($options[$answer])) {
                $errors[] = $line;

                continue;
            }

            $rows[] = [
                'body' => trim($row['question']),
                'mark' => max(1, (int) ($row['mark'] ?? 1)),
                'options' => array_values($options),
                'correct' => array_search($answer, array_keys($options), true),
            ];
        }

        fclose($handle);

        DB::transaction(function () use ($rows, $exam) {
            foreach ($rows as $row) {
                $this->save($exam->questions()->make(), $row);
            }
        });

        $message = count($rows).' question(s) imported.';

        return back()->with('success', $message)->with('error', $errors ? 'Skipped line(s) '.implode(', ', $errors).': each needs a question, at least two options and an answer letter that matches a filled option.' : null);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['question', 'option_a', 'option_b', 'option_c', 'option_d', 'option_e', 'answer', 'mark']);
            fputcsv($out, ['Which organ produces insulin?', 'Liver', 'Pancreas', 'Kidney', 'Spleen', '', 'B', '1']);
            fclose($out);
        }, 'cbt-questions-template.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{body: string, mark: int, options: list<string>, correct: int}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'mark' => ['required', 'integer', 'min:1', 'max:20'],
            'options' => ['required', 'array', 'min:2', 'max:5'],
            'options.*' => ['nullable', 'string', 'max:1000'],
            'correct' => ['required', 'integer', 'min:0', 'max:4'],
        ], ['correct.required' => 'Choose the correct option.']);

        $options = array_values(array_filter($data['options'], fn ($option) => trim((string) $option) !== ''));
        $correctText = $data['options'][$data['correct']] ?? null;

        if (count($options) < 2 || blank($correctText)) {
            throw ValidationException::withMessages(['options' => 'Enter at least two options and mark a filled option as correct.']);
        }

        return [
            'body' => $data['body'],
            'mark' => (int) $data['mark'],
            'options' => $options,
            'correct' => array_search($correctText, $options, true),
        ];
    }

    /**
     * @param  array{body: string, mark: int, options: list<string>, correct: int}  $data
     */
    private function save(Question $question, array $data): void
    {
        $question->fill(['body' => $data['body'], 'mark' => $data['mark']])->save();

        foreach ($data['options'] as $position => $body) {
            $question->options()->create(['body' => $body, 'is_correct' => $position === $data['correct'], 'position' => $position]);
        }
    }

    private function refuseIfStarted(Exam $exam): ?RedirectResponse
    {
        if ($exam->attempts()->where('status', '!=', AttemptStatus::Invited)->exists()) {
            return back()->with('error', 'Candidates have already started this test, so its questions can no longer be changed.');
        }

        return null;
    }
}
