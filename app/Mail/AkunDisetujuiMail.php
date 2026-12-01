<?php

namespace App\Mail;

use App\Models\Pengguna;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AkunDisetujuiMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Pengguna $pengguna, public string $passwordPlain) {}

    public function build()
    {
        return $this->from(config('mail.from.address'), config('mail.from.name'))
            ->subject('Informasi akun ASAP - Pemko Batam')
            ->view('emails.akun_disetujui')
            ->text('emails.akun_disetujui_text');
    }
}
