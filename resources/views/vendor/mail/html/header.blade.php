@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('images/fuhso-crest.png') }}" class="logo" width="67" height="72" alt="FUHSO crest">
<span class="header-title">{{ config('recruitment.institution') }}</span>
<span class="header-subtitle">Recruitment Portal</span>
</a>
</td>
</tr>
