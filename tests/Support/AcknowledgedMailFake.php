<?php

namespace Tests\Support;

use App\Support\Notifications\BoundedSmtpMailManager;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use Illuminate\Support\Testing\Fakes\PendingMailFake;

final class AcknowledgedMailFake extends MailFake
{
    public static function install(): void
    {
        Mail::swap(new self(app(BoundedSmtpMailManager::class)));
    }

    public function to($users)
    {
        return (new class($this) extends PendingMailFake
        {
            public function send(Mailable $mailable): SentMessage
            {
                parent::send($mailable);

                return \Mockery::mock(SentMessage::class);
            }
        })->to($users);
    }
}
