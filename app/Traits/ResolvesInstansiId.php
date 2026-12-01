<?php

namespace App\Traits;

use App\Models\Instansi;

trait ResolvesInstansiId
{
    /**
     * API callers disable the legacy fallback; web callers retain it for compatibility.
     */
    protected function currentInstansiId(bool $allowFallback = true): int
    {
        if (auth()->check() && auth()->user()->id_instansi) {
            return auth()->user()->id_instansi;
        }

        abort_unless(
            $allowFallback,
            403,
            'Akun ini tidak terhubung dengan instansi.'
        );

        $fallbackId = Instansi::query()->value('id_instansi');

        if (! $fallbackId) {
            abort(500, 'Belum ada data instansi di database. Tambahkan minimal satu data instansi terlebih dahulu.');
        }

        return $fallbackId;
    }

    /**
     * Ambil id_instansi level 1 (induk tertinggi / Sekda) dari instansi
     * milik user yang login.
     *
     * - Kalau user login sebagai Instansi/Sekda (level 1, id_instansi_induk null),
     *   ini akan mengembalikan id miliknya sendiri.
     * - Kalau user login sebagai Unit Layanan (level 2, punya id_instansi_induk),
     *   ini akan naik satu tingkat ke induknya.
     *
     * Dipakai khusus untuk data yang DIKELOLA di level Sekda/Instansi tapi
     * DITAMPILKAN di level Unit Layanan, misalnya Maklumat.
     */
    protected function currentInduknyaInstansiId(): int
    {
        $id = $this->currentInstansiId();

        $instansi = Instansi::find($id);

        if ($instansi && $instansi->id_instansi_induk) {
            return $instansi->id_instansi_induk;
        }

        return $id;
    }
}
