<?php

namespace App\Mail;

use App\Models\TicketOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TicketLinksMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TicketOrder $order,
        public array $links,
    ) {}

    public function build(): self
    {
        return $this->subject('Tiket Anda - '.$this->order->event->nama_event)
            ->view('mail.ticket-links');
    }
}
