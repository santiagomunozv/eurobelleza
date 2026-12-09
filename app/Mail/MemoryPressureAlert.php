<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MemoryPressureAlert extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public int $count,
        public int $threshold,
        public int $windowMinutes,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('⚠️ Eurobelleza: presión de memoria alta en el servidor')
            ->view('emails.memory-pressure-alert');
    }
}
