<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')" />
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ config('recruitment.institution') }}. {{ config('recruitment.address') }}<br>
This is an automated message from the official recruitment portal. Please do not reply to this email.
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
