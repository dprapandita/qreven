<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordSetupMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $link,
    ) {}

    public function build(): self
    {
        return $this->subject('Atur kata sandi akun Qreven Anda')
            ->view('mail.password-setup');
    }
}
