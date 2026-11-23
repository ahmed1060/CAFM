<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ForgotPasswordOtpMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $code
    ) {
    }

    public function build(): self
    {
        return $this->subject('Reset your password')
            ->view('emails.auth.forgot_password_otp')
            ->with([
                'user' => $this->user,
                'code' => $this->code,
            ]);
    }
}
