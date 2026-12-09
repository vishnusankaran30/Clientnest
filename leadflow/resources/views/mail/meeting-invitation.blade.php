<p>Hello,</p>
<p>{{ $host->name }} from {{ $host->company->name }} has invited you to a video meeting.</p>
<p>
    <strong>{{ $meeting->title }}</strong><br>
    {{ $meeting->scheduled_at->format('d M Y, H:i') }} ({{ config('app.timezone') }}), {{ $meeting->duration_minutes }} minutes
</p>
<p><a href="{{ $meeting->meeting_link }}">Join the meeting</a><br>{{ $meeting->meeting_link }}</p>
<p>The attached file adds this meeting to your calendar.</p>
