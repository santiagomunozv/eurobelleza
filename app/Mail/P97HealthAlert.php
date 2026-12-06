<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class P97HealthAlert extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $expected,
        public int $received,
        public string $checkLabel,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('⚠️ Eurobelleza: el bot de Siesa podría no estar corriendo')
            ->view('emails.p97-health-alert');
    }
}
