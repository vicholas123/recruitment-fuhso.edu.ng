<?php

namespace App\Services;

use App\Http\Requests\StoreApplicationRequest;
use App\Mail\VacancyInvitation;
use App\Models\Application;
use App\Models\CandidateInvitation;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Models\Vacancy;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CandidateInviter
{
    public const COLUMNS = ['title', 'surname', 'first_name', 'other_names', 'email', 'phone', 'vacancy_reference', 'department', 'test_id'];

    public const MAX_ROWS = 1000;

    /**
     * @var Collection<string, Vacancy>|null
     */
    private ?Collection $vacanciesByReference = null;

    public function __construct(private ApplicantNotifier $notifier) {}

    /**
     * @return array{rows: list<array<string, mixed>>, errors: list<string>}
     */
    public function parse(string $path): array
    {
        $handle = fopen($path, 'r');
        $header = array_map(fn ($cell) => strtolower(trim((string) $cell, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($handle) ?: []);

        foreach (['surname', 'first_name', 'email'] as $column) {
            if (! in_array($column, $header, true)) {
                fclose($handle);

                return ['rows' => [], 'errors' => ['The file must have the columns from the example: '.implode(', ', self::COLUMNS).'.']];
            }
        }

        $rows = [];
        $errors = [];
        $seen = [];
        $line = 1;

        while (($cells = fgetcsv($handle)) !== false) {
            $line++;

            if (count(array_filter($cells, fn ($cell) => trim((string) $cell) !== '')) === 0) {
                continue;
            }

            if (count($rows) + count($errors) >= self::MAX_ROWS) {
                $errors[] = 'Only the first '.self::MAX_ROWS.' rows were read. Split larger lists into several files.';

                break;
            }

            $cells = array_pad(array_slice($cells, 0, count($header)), count($header), '');
            $raw = array_map(fn ($value) => trim((string) $value), array_combine($header, $cells));
            $row = [
                'line' => $line,
                'title' => $this->normaliseTitle($raw['title'] ?? ''),
                'surname' => $raw['surname'],
                'first_name' => $raw['first_name'],
                'other_names' => ($raw['other_names'] ?? '') ?: null,
                'email' => strtolower($raw['email']),
                'phone' => $this->normalisePhone($raw['phone'] ?? ''),
                'vacancy_reference' => strtoupper($raw['vacancy_reference'] ?? ''),
                'department' => ($raw['department'] ?? '') ?: null,
                'test_id' => $raw['test_id'] ?? '',
            ];
            $key = $row['email'].'|'.$row['vacancy_reference'].'|'.$row['test_id'];

            $problem = match (true) {
                $row['surname'] === '' || $row['first_name'] === '' => 'surname and first name are required',
                mb_strlen($row['surname']) > 80 || mb_strlen($row['first_name']) > 80 || mb_strlen((string) $row['other_names']) > 120 => 'a name is too long',
                ! filter_var($row['email'], FILTER_VALIDATE_EMAIL) || strlen($row['email']) > 150 => "\"{$raw['email']}\" is not a valid email address",
                $row['title'] === null => "title \"{$raw['title']}\" is not one of ".implode(', ', StoreApplicationRequest::TITLES),
                $row['phone'] === false => "phone \"{$raw['phone']}\" is not a valid phone number",
                $row['test_id'] !== '' && ! ctype_digit($row['test_id']) => "test_id \"{$row['test_id']}\" must be the number shown on the invite page",
                isset($seen[$key]) => "{$row['email']} is repeated for the same position (first on line {$seen[$key]})",
                default => null,
            };

            if ($problem) {
                $errors[] = "Line {$line}: {$problem}";

                continue;
            }

            $seen[$key] = $line;
            $rows[] = $row;
        }

        fclose($handle);

        return ['rows' => $rows, 'errors' => $errors];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{sent: int, skipped: list<string>}
     */
    public function inviteToApply(?Vacancy $defaultVacancy, array $rows, User $sender, string $subject, string $body): array
    {
        $sent = 0;
        $skipped = [];

        foreach ($rows as $row) {
            $vacancy = $row['vacancy_reference'] !== '' ? $this->vacancy($row['vacancy_reference']) : $defaultVacancy;
            $department = $vacancy ? $this->department($vacancy, $row['department']) : null;

            $problem = match (true) {
                $row['vacancy_reference'] !== '' && ! $vacancy => "vacancy reference {$row['vacancy_reference']} does not exist",
                ! $vacancy => 'no vacancy_reference, and no default vacancy was chosen',
                ! $vacancy->isOpen() => "vacancy {$vacancy->reference} is not open for applications",
                $department === false => "department \"{$row['department']}\" is not one of the departments for {$vacancy->reference} (use the department name exactly as listed on the invite page)",
                $vacancy->applications()->where('email', $row['email'])->exists() => "{$row['email']} has already applied for {$vacancy->reference}",
                default => null,
            };

            if (! $problem) {
                $previous = CandidateInvitation::where('type', CandidateInvitation::APPLY)->where('vacancy_id', $vacancy->id)->where('email', $row['email'])->first();
                $problem = $previous ? "{$row['email']} was already invited to apply for {$vacancy->reference} on {$previous->created_at->format('j M Y')}" : null;
            }

            if ($problem) {
                $skipped[] = "Line {$row['line']}: {$problem}";

                continue;
            }

            $token = Str::random(40);
            $invitation = CandidateInvitation::create([
                ...$this->personFields($row),
                'department' => $department,
                'type' => CandidateInvitation::APPLY,
                'vacancy_id' => $vacancy->id,
                'invited_by' => $sender->id,
                'token_hash' => ExamAttempt::hashToken($token),
            ]);

            Mail::to($row['email'])->queue(new VacancyInvitation($invitation, $subject, $body, route('applications.create', [$vacancy, 'invitation' => $token])));
            $sent++;
        }

        return ['sent' => $sent, 'skipped' => $skipped];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{sent: int, skipped: list<string>}
     */
    public function inviteToTest(?Exam $defaultExam, array $rows, User $sender, string $subject, string $body): array
    {
        $sent = 0;
        $skipped = [];

        foreach ($rows as $row) {
            [$exam, $problem] = $this->examFor($row, $defaultExam);
            $department = $exam ? $this->department($exam->vacancy, $row['department']) : null;

            if (! $problem && $department === false) {
                $problem = "department \"{$row['department']}\" is not one of the departments for {$exam->vacancy->reference} (use the department name exactly as listed on the invite page)";
            }

            if ($problem) {
                $skipped[] = "Line {$row['line']}: {$problem}";

                continue;
            }

            try {
                DB::transaction(function () use ($exam, $row, $department, $sender, $subject, $body) {
                    $application = Application::where('vacancy_id', $exam->vacancy_id)->where('email', $row['email'])->first()
                        ?? Application::create([
                            ...$this->personFields($row),
                            'department_applied' => $department,
                            'vacancy_id' => $exam->vacancy_id,
                            'source' => Application::SOURCE_INVITED,
                        ])->refresh();

                    $this->notifier->send($application->load('vacancy'), $sender, $subject, $body, $exam);

                    CandidateInvitation::create([
                        ...$this->personFields($row),
                        'department' => $department,
                        'type' => CandidateInvitation::CBT,
                        'vacancy_id' => $exam->vacancy_id,
                        'exam_id' => $exam->id,
                        'application_id' => $application->id,
                        'invited_by' => $sender->id,
                    ]);
                });
                $sent++;
            } catch (\LogicException $exception) {
                $skipped[] = "Line {$row['line']}: {$row['email']} ({$exception->getMessage()})";
            }
        }

        return ['sent' => $sent, 'skipped' => $skipped];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{0: ?Exam, 1: ?string}
     */
    private function examFor(array $row, ?Exam $defaultExam): array
    {
        $vacancy = $row['vacancy_reference'] !== '' ? $this->vacancy($row['vacancy_reference']) : null;

        if ($row['vacancy_reference'] !== '' && ! $vacancy) {
            return [null, "vacancy reference {$row['vacancy_reference']} does not exist"];
        }

        if ($row['test_id'] !== '') {
            $exam = Exam::with('vacancy')->find((int) $row['test_id']);

            return match (true) {
                ! $exam => [null, "test_id {$row['test_id']} does not exist"],
                $vacancy && $exam->vacancy_id !== $vacancy->id => [null, "test_id {$row['test_id']} is for {$exam->vacancy->reference}, not {$vacancy->reference}"],
                default => [$exam, null],
            };
        }

        if (! $vacancy) {
            return $defaultExam ? [$defaultExam, null] : [null, 'no vacancy_reference or test_id, and no default test was chosen'];
        }

        $openTests = $vacancy->exams()->with('vacancy')->where('available_until', '>', now())->get();

        return match ($openTests->count()) {
            0 => [null, "vacancy {$vacancy->reference} has no CBT test that is still open; create one first"],
            1 => [$openTests->first(), null],
            default => [null, "vacancy {$vacancy->reference} has {$openTests->count()} open tests; put the test ID in the test_id column"],
        };
    }

    private function vacancy(string $reference): ?Vacancy
    {
        $this->vacanciesByReference ??= Vacancy::all()->keyBy(fn (Vacancy $vacancy) => strtoupper($vacancy->reference));

        return $this->vacanciesByReference->get($reference);
    }

    private function department(Vacancy $vacancy, ?string $department): string|false|null
    {
        if ($department === null || ! $vacancy->department_choices) {
            return null;
        }

        $choices = collect($vacancy->department_choices);
        $exact = $choices->first(fn (string $choice) => strcasecmp($choice, $department) === 0);
        $byName = $choices->filter(fn (string $choice) => strcasecmp(Str::before($choice, ' ('), $department) === 0);

        return $exact ?? ($byName->count() === 1 ? $byName->first() : false);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, ?string>
     */
    private function personFields(array $row): array
    {
        return [
            'title' => $row['title'],
            'surname' => $row['surname'],
            'first_name' => $row['first_name'],
            'other_names' => $row['other_names'],
            'email' => $row['email'],
            'phone' => $row['phone'],
        ];
    }

    private function normaliseTitle(string $title): ?string
    {
        $title = rtrim($title, '.');

        if ($title === '') {
            return '';
        }

        foreach (StoreApplicationRequest::TITLES as $allowed) {
            if (strcasecmp($allowed, $title) === 0) {
                return $allowed;
            }
        }

        return null;
    }

    private function normalisePhone(string $phone): string|false|null
    {
        if ($phone === '') {
            return null;
        }

        if (! preg_match('/^\+?[0-9 ]{10,16}$/', $phone)) {
            return false;
        }

        return preg_match('/^[789][0-9]{9}$/', $phone) ? '0'.$phone : $phone;
    }
}
