<x-mail::message>
Dear {{ $application->title }} {{ $application->surname }},

{{ $body }}

**Position:** {{ $application->vacancy->title }} ({{ $application->vacancy->reference }})<br>
**Application number:** {{ $application->application_number }}

@if ($cbtLink)
Your personal Computer-Based Test (CBT) link is below. It is unique to you and can be used only once. Do not share it.

<x-mail::button :url="$cbtLink">
Start Computer-Based Test
</x-mail::button>
@endif

You can also view this notice on the portal by checking your application status.

Registrar,<br>
{{ config('recruitment.institution') }}
</x-mail::message>
