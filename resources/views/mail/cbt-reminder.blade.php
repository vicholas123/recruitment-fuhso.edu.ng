<x-mail::message>
Dear {{ $application->title }} {{ $application->surname }},

@php($latestStart = $exam->available_until->copy()->subMinutes($exam->duration_minutes))
@if ($kind === \App\Mail\CbtReminder::OPENING)
This is a reminder that your Computer-Based Test for the position below opens **{{ $exam->available_from->format('l, j F Y \a\t g:i a') }}** (Nigerian time).
@elseif ($latestStart->isFuture())
You have not yet started your Computer-Based Test. To have the full {{ $exam->duration_minutes }} minutes, start no later than **{{ $latestStart->format('g:i a \o\n l, j F') }}** (Nigerian time). The test closes at **{{ $exam->available_until->format('g:i a') }}**.
@else
You have not yet started your Computer-Based Test. It closes at **{{ $exam->available_until->format('g:i a \o\n l, j F') }}** (Nigerian time) and ends at that time even if you have not used your full {{ $exam->duration_minutes }} minutes. Please start now.
@endif

**Position:** {{ $application->vacancy->title }} ({{ $application->vacancy->reference }})<br>
**Application number:** {{ $application->application_number }}

<x-mail::table>
| | |
|:--|:--|
| **Test** | {{ $exam->title }} |
| **Opens** | {{ $exam->available_from->format('l, j F Y \a\t g:i a') }} (Nigerian time) |
| **Closes** | {{ $exam->available_until->format('l, j F Y \a\t g:i a') }} (Nigerian time) |
| **Duration** | {{ $exam->duration_minutes }} minutes, starting when you click Start |
</x-mail::table>

@if ($cbtLink)
<x-mail::button :url="$cbtLink">
Open my Computer-Based Test
</x-mail::button>

This is the same personal link as in your invitation. Do not share it.@if ($kind === \App\Mail\CbtReminder::OPENING) If you have not done so yet, use [Check my computer]({{ $cbtLink }}/check) today to test your browser, connection{{ $exam->require_camera ? ', camera' : '' }}{{ $exam->monitor_noise ? ', microphone' : '' }} and full screen. It does not start the test.@endif
@else
Use the **Open my Computer-Based Test** button in your invitation email to take the test.
@endif

Use **Google Chrome or Microsoft Edge** on a laptop or desktop computer, with a stable internet connection, and keep your application number ready. The full preparation checklist is in your invitation email.

If you have a problem, email the Office of the Registrar at {{ config('recruitment.contact_email') }} and quote your application number.

Registrar,<br>
{{ config('recruitment.institution') }}
</x-mail::message>
