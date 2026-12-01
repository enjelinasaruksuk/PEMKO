<?php

namespace App\Mail;

use App\Models\Pengguna;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordDiaturUlangMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Pengguna $pengguna, public string $passwordPlain) {}

    public function build(): static
    {
        return $this->from(config('mail.from.address'), config('mail.from.name'))
            ->subject('Informasi akun ASAP - Pemko Batam')
            ->view('emails.password_diatur_ulang')
            ->text('emails.password_diatur_ulang_text');
    }
}
