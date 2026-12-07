<x-mail::message>
Dear {{ trim($invitation->title.' '.$invitation->surname) }},

{{ $body }}

<x-mail::table>
| | |
|:--|:--|
| **Position** | {{ $vacancy->title }} |
| **Reference** | {{ $vacancy->reference }} |
| **Closing date** | {{ $vacancy->closes_at->format('l, j F Y') }} |
</x-mail::table>

<x-mail::button :url="$applyLink">
Apply for this position
</x-mail::button>

The link opens the application form with your name and contact details already filled in. You will need your CV and credentials (PDF) and a passport photograph to complete it.

If you have any questions, email the Office of the Registrar at {{ config('recruitment.contact_email') }}.

Registrar,<br>
{{ config('recruitment.institution') }}
</x-mail::message>
