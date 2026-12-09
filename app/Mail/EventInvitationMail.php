<?php

namespace App\Mail;

use App\Models\EventInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EventInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public EventInvitation $invitation,
        public string $link,
    ) {}

    public function build(): self
    {
        return $this->subject('Undangan tim '.$this->invitation->event->nama_event)
            ->view('mail.event-invitation');
    }
}
