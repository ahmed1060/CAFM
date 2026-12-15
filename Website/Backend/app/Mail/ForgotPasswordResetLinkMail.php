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
class ForgotPasswordResetLinkMail extends Mailable implements ShouldBeEncrypted
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $resetUrl
    ) {
    }

    public function build(): self
    {
        return $this->subject('Reset your password')
            ->view('emails.auth.forgot_password_reset_link')
            ->with([
                'user' => $this->user,
                'resetUrl' => $this->resetUrl,
            ]);
    }
}
