<?php

namespace App\Http\Controllers;

use App\Enums\AttemptStatus;
use App\Models\AttemptEvent;
use App\Models\AttemptSnapshot;
use App\Models\ExamAttempt;
use App\Services\CbtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CbtController extends Controller
{
    public function __construct(private CbtService $cbt) {}

    public function welcome(string $token): View|RedirectResponse
    {
        $attempt = $this->attempt($token);

        if ($attempt->status === AttemptStatus::InProgress) {
            return redirect()->route('cbt.test', $token);
        }

        if ($attempt->status === AttemptStatus::Submitted) {
            return redirect()->route('cbt.finished', $token);
        }

        return view('cbt.welcome', [
            'token' => $token,
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'application' => $attempt->application,
        ]);
    }

    public function check(string $token): View|RedirectResponse
    {
        $attempt = $this->attempt($token);

        if ($attempt->status === AttemptStatus::InProgress) {
            return redirect()->route('cbt.test', $token);
        }

        if ($attempt->status === AttemptStatus::Submitted) {
            return redirect()->route('cbt.finished', $token);
        }

        return view('cbt.check', [
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'application' => $attempt->application,
            'token' => $token,
        ]);
    }

    public function ping(string $token): JsonResponse
    {
        $this->attempt($token);

        return response()->json(['ok' => true])->header('Cache-Control', 'no-store');
    }

    public function start(Request $request, string $token): RedirectResponse
    {
        $attempt = $this->attempt($token);

        $request->validate([
            'application_number' => ['required', 'string'],
            'confirm' => ['accepted'],
            'proctoring_consent' => $attempt->exam->isProctored() ? ['accepted'] : ['nullable'],
        ], [
            'confirm.accepted' => 'Please confirm that you have read the instructions.',
            'proctoring_consent.accepted' => 'You must agree to the monitoring of this test before you can start.',
        ]);

        if (strtoupper(trim($request->string('application_number'))) !== $attempt->application->application_number) {
            return back()->withErrors(['application_number' => 'The application number does not match this test invitation.']);
        }

        if ($attempt->status === AttemptStatus::Invited && ! $attempt->exam->isAvailableNow()) {
            return back()->withErrors(['application_number' => 'This test is not open at the moment. Check the date and time in your invitation.']);
        }

        if ($attempt->status === AttemptStatus::Invited && $attempt->exam->require_camera && ! $attempt->hasCompletedRoomScan()) {
            return back()->withErrors(['application_number' => 'Complete the room scan before you start.']);
        }

        $deviceToken = $request->cookie($this->deviceCookieName($attempt)) ?: Str::random(40);
        Cookie::queue($this->deviceCookieName($attempt), $deviceToken, 60 * 24 * 7);

        $attempt = $this->cbt->start($attempt, $request->ip(), ExamAttempt::hashToken($deviceToken));

        if ($attempt->exam->isProctored() && $attempt->proctoring_consented_at === null) {
            $attempt->forceFill(['proctoring_consented_at' => now()])->save();
        }

        return redirect()->route('cbt.test', $token);
    }

    public function test(Request $request, string $token): View|RedirectResponse|Response
    {
        $attempt = $this->attempt($token);

        if ($attempt->status === AttemptStatus::Invited) {
            return redirect()->route('cbt.welcome', $token);
        }

        if (! $attempt->hasTimeLeft()) {
            $this->cbt->submit($attempt);

            return redirect()->route('cbt.finished', $token);
        }

        if (! $this->isStartingDevice($request, $attempt)) {
            return $this->locked($attempt);
        }

        $order = $attempt->question_order;
        $questions = $attempt->exam->questions()
            ->whereIn('id', $order)
            ->with('options:id,question_id,body,position')
            ->get(['id', 'section', 'body'])
            ->sortBy(fn ($question) => array_search($question->id, $order, true))
            ->values();

        if ($attempt->exam->shuffle_options) {
            $questions->each(fn ($question) => $question->setRelation(
                'options',
                $question->options->sortBy(fn ($option) => crc32($attempt->id.'-'.$option->id))->values(),
            ));
        }

        return view('cbt.test', [
            'token' => $token,
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'application' => $attempt->application,
            'questions' => $questions,
            'answers' => $attempt->answers()->pluck('question_option_id', 'question_id'),
        ]);
    }

    public function answer(Request $request, string $token): JsonResponse
    {
        $attempt = $this->attempt($token);

        if (! $attempt->hasTimeLeft()) {
            $this->cbt->submit($attempt);

            return response()->json(['submitted' => true, 'redirect' => route('cbt.finished', $token)], 409);
        }

        if (! $this->isStartingDevice($request, $attempt)) {
            return response()->json(['locked' => true, 'redirect' => route('cbt.test', $token)], 403);
        }

        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'option_id' => ['nullable', 'integer'],
        ]);

        $this->cbt->answer($attempt, $data['question_id'], $data['option_id'] ?? null);

        return response()->json(['saved' => true, 'seconds_left' => $attempt->secondsLeft()]);
    }

    public function roomScan(Request $request, string $token): JsonResponse
    {
        $attempt = $this->attempt($token);

        if (! $attempt->exam->require_camera) {
            return response()->json(['saved' => false, 'reason' => 'not_enabled'], 404);
        }

        if ($attempt->status !== AttemptStatus::Invited || ! $attempt->exam->isAvailableNow()) {
            return response()->json(['saved' => false, 'reason' => 'not_available'], 409);
        }

        $data = $request->validate([
            'step' => ['required', Rule::in(array_keys(AttemptSnapshot::ROOM_SCAN_STEPS))],
            'image' => ['required', 'file', 'mimes:jpg,jpeg', 'max:600'],
            'face_count' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        $previous = $attempt->snapshots()->where('kind', 'room_scan')->where('label', $data['step'])->get();
        Storage::delete($previous->pluck('path')->all());
        AttemptSnapshot::whereKey($previous->modelKeys())->delete();

        $attempt->snapshots()->create([
            'kind' => 'room_scan',
            'label' => $data['step'],
            'path' => $request->file('image')->store('proctoring/'.$attempt->exam_id.'/'.$attempt->id),
            'face_count' => $data['face_count'] ?? null,
            'taken_at' => now(),
        ]);

        return response()->json(['saved' => true, 'complete' => $attempt->hasCompletedRoomScan()]);
    }

    public function recording(Request $request, string $token): JsonResponse
    {
        $attempt = $this->attempt($token);

        if ($response = $this->refuseProctoringRequest($request, $attempt, $attempt->exam->monitor_noise)) {
            return $response;
        }

        $data = $request->validate([
            'audio' => ['required', 'file', 'mimetypes:audio/webm,video/webm,audio/ogg,audio/mp4,audio/x-m4a', 'max:600'],
            'duration' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $recordings = $attempt->recordings()->reorder();

        if ($recordings->count() >= config('recruitment.proctoring.max_clips_per_attempt')) {
            return response()->json(['saved' => false, 'reason' => 'limit'], 429);
        }

        $latest = $attempt->recordings()->reorder()->latest('recorded_at')->value('recorded_at');

        if ($latest && now()->diffInSeconds($latest, true) < 20) {
            return response()->json(['saved' => false, 'reason' => 'too_soon'], 429);
        }

        $file = $request->file('audio');

        $attempt->recordings()->create([
            'path' => $file->storeAs('proctoring/'.$attempt->exam_id.'/'.$attempt->id, Str::random(40).'.'.($file->getMimeType() === 'audio/mp4' ? 'm4a' : 'webm')),
            'mime_type' => $file->getMimeType(),
            'duration_seconds' => $data['duration'],
            'recorded_at' => now(),
        ]);

        return response()->json(['saved' => true]);
    }

    public function snapshot(Request $request, string $token): JsonResponse
    {
        $attempt = $this->attempt($token);

        if ($response = $this->refuseProctoringRequest($request, $attempt, $attempt->exam->require_camera)) {
            return $response;
        }

        $data = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg', 'max:400'],
            'face_count' => ['nullable', 'integer', 'min:0', 'max:20'],
            'looking_away' => ['nullable', 'boolean'],
        ]);

        $latest = $attempt->snapshots()->reorder()->where('kind', 'periodic')->latest('taken_at')->value('taken_at');

        if ($latest && now()->diffInSeconds($latest, true) < 10) {
            return response()->json(['saved' => false, 'reason' => 'too_soon'], 429);
        }

        $attempt->snapshots()->create([
            'path' => $request->file('image')->store('proctoring/'.$attempt->exam_id.'/'.$attempt->id),
            'face_count' => $data['face_count'] ?? null,
            'looking_away' => isset($data['looking_away']) ? (bool) $data['looking_away'] : null,
            'taken_at' => now(),
        ]);

        return response()->json(['saved' => true]);
    }

    public function event(Request $request, string $token): JsonResponse
    {
        $attempt = $this->attempt($token);

        if ($response = $this->refuseProctoringRequest($request, $attempt, $attempt->exam->isProctored())) {
            return $response;
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(AttemptEvent::TYPES))],
            'detail' => ['nullable', 'string', 'max:120'],
        ]);

        $recentDuplicate = $attempt->events()->reorder()
            ->where('type', $data['type'])
            ->where('occurred_at', '>=', now()->subSeconds(10))
            ->exists();

        if (! $recentDuplicate) {
            $attempt->events()->create([...$data, 'occurred_at' => now()]);
        }

        return response()->json(['saved' => ! $recentDuplicate]);
    }

    public function submit(Request $request, string $token): RedirectResponse|Response
    {
        $attempt = $this->attempt($token);

        if ($attempt->hasTimeLeft() && ! $this->isStartingDevice($request, $attempt)) {
            return $this->locked($attempt);
        }

        if ($attempt->status !== AttemptStatus::Invited) {
            $this->cbt->submit($attempt);
        }

        return redirect()->route('cbt.finished', $token);
    }

    public function finished(string $token): View|RedirectResponse
    {
        $attempt = $this->attempt($token);

        if ($attempt->status !== AttemptStatus::Submitted) {
            return redirect()->route('cbt.welcome', $token);
        }

        return view('cbt.finished', ['attempt' => $attempt, 'application' => $attempt->application]);
    }

    private function refuseProctoringRequest(Request $request, ExamAttempt $attempt, bool $enabled): ?JsonResponse
    {
        if (! $enabled) {
            return response()->json(['saved' => false, 'reason' => 'not_enabled'], 404);
        }

        if (! $attempt->hasTimeLeft()) {
            return response()->json(['saved' => false, 'reason' => 'not_in_progress'], 409);
        }

        if (! $this->isStartingDevice($request, $attempt)) {
            return response()->json(['saved' => false, 'reason' => 'locked'], 403);
        }

        return null;
    }

    private function isStartingDevice(Request $request, ExamAttempt $attempt): bool
    {
        $deviceToken = $request->cookie($this->deviceCookieName($attempt));

        if ($attempt->device_hash === null) {
            $deviceToken = $deviceToken ?: Str::random(40);
            Cookie::queue($this->deviceCookieName($attempt), $deviceToken, 60 * 24 * 7);

            return $this->cbt->claimDevice($attempt, ExamAttempt::hashToken($deviceToken));
        }

        return is_string($deviceToken) && hash_equals($attempt->device_hash, ExamAttempt::hashToken($deviceToken));
    }

    private function deviceCookieName(ExamAttempt $attempt): string
    {
        return 'cbt_device_'.$attempt->id;
    }

    private function locked(ExamAttempt $attempt): Response
    {
        return response()->view('cbt.locked', ['attempt' => $attempt, 'application' => $attempt->application], 403);
    }

    private function attempt(string $token): ExamAttempt
    {
        $attempt = ExamAttempt::findByToken($token);

        abort_unless($attempt, 404, 'This test link is not valid. Use the exact link in your invitation email.');

        return $attempt->load(['exam', 'application.vacancy']);
    }
}
