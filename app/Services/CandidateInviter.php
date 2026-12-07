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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CandidateInviter
{
    public const COLUMNS = ['title', 'surname', 'first_name', 'other_names', 'email', 'phone'];

    public const MAX_ROWS = 1000;

    public function __construct(private ApplicantNotifier $notifier) {}

    /**
     * @return array{rows: list<array{line: int, title: string, surname: string, first_name: string, other_names: ?string, email: string, phone: ?string}>, errors: list<string>}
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
            ];

            $problem = match (true) {
                $row['surname'] === '' || $row['first_name'] === '' => 'surname and first name are required',
                mb_strlen($row['surname']) > 80 || mb_strlen($row['first_name']) > 80 || mb_strlen((string) $row['other_names']) > 120 => 'a name is too long',
                ! filter_var($row['email'], FILTER_VALIDATE_EMAIL) || strlen($row['email']) > 150 => "\"{$raw['email']}\" is not a valid email address",
                $row['title'] === null => "title \"{$raw['title']}\" is not one of ".implode(', ', StoreApplicationRequest::TITLES),
                $row['phone'] === false => "phone \"{$raw['phone']}\" is not a valid phone number",
                isset($seen[$row['email']]) => "{$row['email']} is repeated (first on line {$seen[$row['email']]})",
                default => null,
            };

            if ($problem) {
                $errors[] = "Line {$line}: {$problem}";

                continue;
            }

            $seen[$row['email']] = $line;
            $rows[] = $row;
        }

        fclose($handle);

        return ['rows' => $rows, 'errors' => $errors];
    }

    /**
     * @param  list<array{line: int, title: string, surname: string, first_name: string, other_names: ?string, email: string, phone: ?string}>  $rows
     * @return array{sent: int, skipped: list<string>}
     */
    public function inviteToApply(Vacancy $vacancy, array $rows, User $sender, string $subject, string $body): array
    {
        $sent = 0;
        $skipped = [];

        foreach ($rows as $row) {
            if ($vacancy->applications()->where('email', $row['email'])->exists()) {
                $skipped[] = "Line {$row['line']}: {$row['email']} has already applied for this position";

                continue;
            }

            $previous = CandidateInvitation::where('type', CandidateInvitation::APPLY)->where('vacancy_id', $vacancy->id)->where('email', $row['email'])->first();

            if ($previous) {
                $skipped[] = "Line {$row['line']}: {$row['email']} was already invited to apply on {$previous->created_at->format('j M Y')}";

                continue;
            }

            $token = Str::random(40);
            $invitation = CandidateInvitation::create([
                ...$this->personFields($row),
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
     * @param  list<array{line: int, title: string, surname: string, first_name: string, other_names: ?string, email: string, phone: ?string}>  $rows
     * @return array{sent: int, skipped: list<string>}
     */
    public function inviteToTest(Exam $exam, array $rows, User $sender, string $subject, string $body): array
    {
        $sent = 0;
        $skipped = [];

        foreach ($rows as $row) {
            try {
                DB::transaction(function () use ($exam, $row, $sender, $subject, $body) {
                    $application = Application::where('vacancy_id', $exam->vacancy_id)->where('email', $row['email'])->first()
                        ?? Application::create([
                            ...$this->personFields($row),
                            'vacancy_id' => $exam->vacancy_id,
                            'source' => Application::SOURCE_INVITED,
                        ])->refresh();

                    $this->notifier->send($application->load('vacancy'), $sender, $subject, $body, $exam);

                    CandidateInvitation::create([
                        ...$this->personFields($row),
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
     * @param  array{title: string, surname: string, first_name: string, other_names: ?string, email: string, phone: ?string}  $row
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
