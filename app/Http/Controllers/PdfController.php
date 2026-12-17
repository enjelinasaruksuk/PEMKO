<?php

namespace App\Http\Controllers;

use App\Models\Maklumat;
use App\Models\Perda;
use App\Models\Perwali;
use App\Models\ProfilUnitLayanan;
use App\Models\Sk;
use App\Models\TandaTangan;
use App\Traits\ResolvesInstansiId;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class PdfController extends Controller
{
    use ResolvesInstansiId;

    public function sk(Sk $sk)
    {
        abort_unless(
            $sk->review_status === Sk::REVIEW_APPROVED
                && $sk->pengesahan === 'Sudah disetujui'
                && $sk->konfirmasi === 'Sudah disetujui',
            403,
            'SK belum selesai diperiksa dan disahkan.'
        );

        return $this->renderSk($sk);
    }

    public function previewSk(Sk $sk)
    {
        abort_unless(optional(auth()->user()->role)->nama_role === 'admin', 403);
        abort_unless($sk->review_status === Sk::REVIEW_PENDING_ADMIN, 404);

        return $this->renderSk($sk, true);
    }

    /**
     * Draft SK untuk Instansi (penyetuju) agar bisa memeriksa sebelum menyetujui.
     * Hanya saat SK sudah diteruskan Admin; tanpa tanda tangan (tanda tangan baru muncul setelah disetujui).
     * Akses unit pemilik / instansi induk dicek di renderSk() lewat authorizeAkses().
     */
    public function draftSk(Sk $sk)
    {
        abort_unless(optional(auth()->user()->role)->nama_role === 'instansi', 403);
        abort_unless($sk->review_status === Sk::REVIEW_PENDING_INSTANSI, 404, 'Draft SK hanya tersedia saat menunggu persetujuan Instansi.');

        return $this->renderSk($sk, true);
    }

    private function renderSk(Sk $sk, bool $preview = false)
    {
        $unit = $sk->instansi;
        $namaInstansiLevel1 = $unit->induk?->nama_instansi
            ?: $unit->nama_instansi;
        $this->authorizeAkses($sk);

        $kop = ProfilUnitLayanan::where('id_instansi', $unit->id_instansi)->first();
        $instansiPenandaTangan = $unit->induk ?: $unit;
        $profilPenandaTangan = ProfilUnitLayanan::where('id_instansi', $instansiPenandaTangan->id_instansi)->first();
        $jabatanTtd = trim((string) ($profilPenandaTangan?->nama_jabatan ?: $profilPenandaTangan?->nama_unit));
        $jabatanTtd = preg_replace('/^\s*Plt\.?\s*/i', '', $jabatanTtd);

        abort_if(! $kop, 404, 'Profil pemilik SK belum dilengkapi, kop surat belum bisa dibuat.');
        $perdaList = Perda::where('id_instansi', $unit->id_instansi)->orderBy('id')->get();
        $perwaliList = Perwali::where('id_instansi', $unit->id_instansi)->orderBy('id')->get();

        $ttd = $preview ? null : $this->signatureImage($sk->ttd_nip ?? '');

        $lambangPath = public_path('images/lambang-batam.png');
        $logoSk = file_exists($lambangPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($lambangPath))
            : null;

        return Pdf::loadView('pdf.sk', [
            'sk' => $sk,
            'namaUnit' => $unit->nama_instansi,
            'kop' => $kop,
            'logoSk' => $logoSk,
            'ttd' => $ttd,
            'layananList' => $sk->pelayanan()->with('details')->orderBy('nama_layanan')->get(),
            'perdaList' => $perdaList,
            'namaInstansiLevel1' => $namaInstansiLevel1,
            'jabatanTtd' => $jabatanTtd,
            'perwaliList' => $perwaliList,
        ])->setPaper('a4')->stream(($preview ? 'Draf-SK-' : 'SK-') . $sk->id . '.pdf');
    }

    public function maklumat(Maklumat $maklumat)
    {
        abort_unless($maklumat->status === 'disetujui', 403, 'Maklumat belum disetujui.');
        $this->authorizeMaklumat($maklumat);

        $maklumat->loadMissing('instansi.induk');
        $instansiMaklumat = $maklumat->instansi;
        abort_if(! $instansiMaklumat, 404, 'Instansi Maklumat tidak ditemukan.');
        $tampilkanDetailPenjabat = ! (
            (int) $instansiMaklumat->level_instansi === 1
            && mb_stripos($instansiMaklumat->nama_instansi, 'sekretariat daerah') !== false
        );

        $instansiPenandaTangan = $instansiMaklumat->induk ?: $instansiMaklumat;
        $dataPenjabatLama = blank($maklumat->nama_penjabat) || blank($maklumat->nip_penjabat);
        $profilPenandaTangan = null;

        if ($dataPenjabatLama || $maklumat->pangkat_penjabat === null) {
            $profilPenandaTangan = ProfilUnitLayanan::where('id_instansi', $instansiPenandaTangan->id_instansi)->first();
        }

        if ($dataPenjabatLama) {
            Log::warning('Maklumat lama dicetak dengan data penjabat dari profil instansi.', [
                'maklumat_id' => $maklumat->id,
                'id_instansi' => $maklumat->id_instansi,
            ]);
            abort_if(! $profilPenandaTangan, 404, 'Profil instansi level 1 belum dilengkapi.');

            $nama = $profilPenandaTangan->nama_kepala;
            $nip = preg_replace('/\D/', '', $profilPenandaTangan->nip ?? '');
            $pangkat = $profilPenandaTangan->pangkat;
        } else {
            $nama = $maklumat->nama_penjabat;
            $nip = preg_replace('/\D/', '', $maklumat->nip_penjabat);
            $pangkat = $maklumat->pangkat_penjabat;

            if (
                $pangkat === null
                && $profilPenandaTangan
                && preg_replace('/\D/', '', $profilPenandaTangan->nip ?? '') === $nip
            ) {
                $pangkat = $profilPenandaTangan->pangkat;
            }
        }

        $ttd = $this->signatureImage($nip);

        $lambangPath = public_path('images/lambang-batam.png');
        $latarPath = public_path('images/maklumat/latar-maklumat-hd.jpg');
        abort_unless(
            file_exists($lambangPath) && file_exists($latarPath),
            500,
            'Aset poster Maklumat belum tersedia.'
        );

        return Pdf::loadView('pdf.maklumat', [
            'tanggal' => 'Batam, ' . ($maklumat->disetujui_pada ?? $maklumat->tanggal_input ?? now())->translatedFormat('d F Y'),
            'instansi' => $instansiMaklumat->nama_instansi,
            'nama' => $nama,
            'pangkat' => $pangkat,
            'nip' => $nip,
            'tampilkanDetailPenjabat' => $tampilkanDetailPenjabat,
            'ttd' => $ttd,
        ])->setPaper('a4')->stream('Maklumat-' . $maklumat->id . '.pdf');
    }

    /**
     * Admin: semua. Unit pemilik SK: boleh. Instansi induknya: boleh.
     */
    private function authorizeAkses(Sk $sk): void
    {
        $user = auth()->user();

        if (optional($user->role)->nama_role === 'admin') {
            return;
        }

        $idSaya = $user->id_instansi;
        $idPemilik = $sk->id_instansi;
        $idInduk = optional($sk->instansi)->id_instansi_induk;

        abort_unless($idSaya && ($idSaya === $idPemilik || $idSaya === $idInduk), 403);
    }

    private function authorizeMaklumat(Maklumat $maklumat): void
    {
        $user = auth()->user();
        $role = optional($user->role)->nama_role;

        if ($role === 'admin') {
            return;
        }

        $idInstansiUser = $user->id_instansi;
        $idIndukUser = $user->instansi?->id_instansi_induk;
        $bolehAkses = $role === 'instansi'
            ? $idInstansiUser === $maklumat->id_instansi
            : $role === 'unit_layanan' && $idIndukUser === $maklumat->id_instansi;

        abort_unless($bolehAkses, 403, 'Anda tidak memiliki akses ke Maklumat ini.');
    }

    private function signatureImage(string $nip): string
    {
        $nip = preg_replace('/\D/', '', $nip);
        $signature = $nip ? TandaTangan::find($nip) : null;

        abort_if(
            ! $signature || blank($signature->gambar),
            422,
            'Spesimen tanda tangan untuk NIP pejabat tidak ditemukan.'
        );

        return 'data:image/png;base64,' . $signature->gambar;
    }
}
