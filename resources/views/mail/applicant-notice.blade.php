<x-mail::message>
Dear {{ $application->title }} {{ $application->surname }},

{{ $body }}

**Position:** {{ $application->vacancy->title }} ({{ $application->vacancy->reference }})<br>
**Application number:** {{ $application->application_number }}

@if ($cbtLink && $exam)
## Your test

<x-mail::table>
| | |
|:--|:--|
| **Test** | {{ $exam->title }} |
| **Opens** | {{ $exam->available_from->format('l, j F Y \a\t g:i a') }} (Nigerian time) |
| **Closes** | {{ $exam->available_until->format('l, j F Y \a\t g:i a') }} (Nigerian time) |
| **Duration** | {{ $exam->duration_minutes }} minutes, starting when you click Start |
| **Questions** | {{ $exam->questionCount() }} |
</x-mail::table>

@php($latestStart = $exam->available_until->copy()->subMinutes($exam->duration_minutes))
@if ($latestStart->gt($exam->available_from))
You may start at any time while the test is open. The test ends at the closing time even if you have not used your full {{ $exam->duration_minutes }} minutes, so start no later than **{{ $latestStart->format('g:i a \o\n l, j F') }}** to have the full time.
@else
Start as soon as the test opens. The test ends at the closing time, even if you have not used your full {{ $exam->duration_minutes }} minutes.
@endif

<x-mail::button :url="$cbtLink">
Open my Computer-Based Test
</x-mail::button>

This link is personal to you. Do not share it. The link opens a welcome page; the timer starts only when you click **Start test** there.

## Before the test

- **Check your computer now, not on the test day:** open [Check my computer]({{ $cbtLink }}/check) on the computer you will use. It tests your browser, internet connection{{ $exam->require_camera ? ', camera' : '' }}{{ $exam->monitor_noise ? ', microphone' : '' }} and full screen. It does not start the test or use any of your test time.

- Use **Google Chrome or Microsoft Edge** on a **laptop or desktop computer**. Phones and tablets are not suitable.
- Make sure you have a **stable internet connection** and that your computer is **charged or plugged in**.
- Keep your **application number** ({{ $application->application_number }}) ready; you will type it to start.
@if ($exam->require_camera || $exam->monitor_noise)
- This test is **monitored**. Check that your **{{ $exam->require_camera && $exam->monitor_noise ? 'camera and microphone work' : ($exam->require_camera ? 'camera works' : 'microphone works') }}** and are not being used by another application (for example Zoom, Teams or WhatsApp calls).
- Sit **alone in a quiet, well-lit room**, facing the camera with your face clearly visible. Remove earphones and earpieces.
@endif
@if ($exam->require_camera)
- Before the timer starts you will do a short **room scan**: you will show the room around you and both ears to the camera.
@endif
@if ($exam->block_second_screen)
- Use **one screen only**. Disconnect any extra monitor or HDMI display before you start.
@endif
- Close other programs and browser tabs.

## During the test

- The test runs in **full screen**. If you leave full screen, the questions are hidden until you return; the timer keeps running.
- The test can only be continued on the **device you start it on**.
- Copying and pasting are disabled.
- Your answers are **saved automatically** as you go. If you are disconnected, open the same link again on the same device to continue.
- Your test is submitted automatically when the time runs out.

If you have a problem before or during the test, email the Office of the Registrar at {{ config('recruitment.contact_email') }} and quote your application number.
@elseif ($cbtLink)
Your personal Computer-Based Test (CBT) link is below. It is personal to you. Do not share it.

<x-mail::button :url="$cbtLink">
Open my Computer-Based Test
</x-mail::button>
@endif

You can also view this notice on the portal by checking your application status.

Registrar,<br>
{{ config('recruitment.institution') }}
</x-mail::message>
