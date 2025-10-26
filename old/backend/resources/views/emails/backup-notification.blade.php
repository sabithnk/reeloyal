@component('mail::message')
# {{ $title }}

{{ $message }}

@if(isset($data))
@component('mail::panel')
**Details:**
@foreach($data as $key => $value)
- {{ ucfirst(str_replace('_', ' ', $key)) }}: {{ $value }}
@endforeach
@endcomponent
@endif

@component('mail::button', ['url' => config('app.url') . '/admin/backups'])
View Backup Dashboard
@endcomponent

This notification was sent at {{ $timestamp }}.

Thanks,<br>
{{ config('app.name') }} Backup System
@endcomponent 