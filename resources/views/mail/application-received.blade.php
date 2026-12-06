<x-mail::message>
# Application Received

Dear {{ $application->title }} {{ $application->surname }},

Thank you for applying for the position of **{{ $application->vacancy->title }}** ({{ $application->vacancy->reference }}) at the Federal University of Health Sciences, Otukpo.

Your application number is **{{ $application->application_number }}**. Please keep it safe; you will need it, together with this email address, to check the status of your application.

<x-mail::button :url="route('status.show')">
Check Application Status
</x-mail::button>

Only shortlisted candidates will be contacted for the next stage of the recruitment process.

Registrar,<br>
{{ config('recruitment.institution') }}
</x-mail::message>
