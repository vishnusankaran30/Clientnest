<?php

namespace App\Mail;

use App\Models\Meeting;
use App\Models\User;
use App\Support\IcsEvent;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class MeetingInvitation extends Mailable
{
    public function __construct(public readonly Meeting $meeting, public readonly User $host)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Meeting: '.$this->meeting->title,
            replyTo: [new Address($this->host->email, $this->host->name)],
        );
    }

    public function content(): Content
    {
        // A plain Blade view (not Markdown); {{ }} escapes everything typed by a user.
        return new Content(view: 'mail.meeting-invitation');
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => IcsEvent::for($this->meeting), 'meeting.ics')
                ->withMime('text/calendar'),
        ];
    }
}
