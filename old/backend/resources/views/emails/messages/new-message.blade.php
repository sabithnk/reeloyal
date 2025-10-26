@component('mail::message')
# {{ $message->type === 'announcement' ? 'New Chapter Announcement' : 'New Message' }}

@if($message->type === 'announcement')
A new announcement has been posted in your chapter.
@else
You have received a new message from {{ $message->sender->name }}.
@endif

**Subject:** {{ $message->subject }}

**Content:**
{{ $message->content }}

@if($message->type === 'direct')
@component('mail::button', ['url' => config('app.frontend_url') . '/messages/' . $message->uuid])
View Message
@endcomponent
@else
@component('mail::button', ['url' => config('app.frontend_url') . '/announcements/' . $message->uuid])
View Announcement
@endcomponent
@endif

Thanks,<br>
{{ config('app.name') }}
@endcomponent 