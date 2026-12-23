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
class TwoFactorOtpMail extends Mailable implements ShouldBeEncrypted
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
        return $this->subject('Your verification code')
            ->view('emails.auth.two_factor_code')
            ->with([
                'user' => $this->user,
                'code' => $this->code,
            ]);
    }
}
