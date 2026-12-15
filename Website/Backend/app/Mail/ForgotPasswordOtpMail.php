<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Carries a secret, so its queued copy is encrypted (SEC-17).
 */
class ForgotPasswordOtpMail extends Mailable implements ShouldBeEncrypted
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
