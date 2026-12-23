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
class AccountActivatedMail extends Mailable implements ShouldBeEncrypted
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public User $user,
        public string $setPasswordUrl,
        public string $loginUrl
    ) {
    }

    public function build(): self
    {
        return $this->subject('Your account has been activated')
            ->view('emails.auth.account_activated')
            ->with([
                'user' => $this->user,
                'setPasswordUrl' => $this->setPasswordUrl,
                'loginUrl' => $this->loginUrl,
            ]);
    }
}
