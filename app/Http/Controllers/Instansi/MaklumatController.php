<?php

namespace App\Http\Controllers\Instansi;

use App\Http\Controllers\Controller;
use App\Models\Maklumat;
use App\Models\ProfilUnitLayanan;
use App\Models\TandaTangan;
use App\Traits\ResolvesInstansiId;
use Illuminate\Http\Request;

class MaklumatController extends Controller
{
    use ResolvesInstansiId;

    public function index()
    {
        $idSaya = $this->currentInstansiId();
        $profilPenjabat = ProfilUnitLayanan::where('id_instansi', $idSaya)->first();

        // Instansi yang belum punya maklumat sama sekali: buatkan otomatis
        // dengan status pending supaya langsung tampil dan menunggu admin.
        if (! Maklumat::where('id_instansi', $idSaya)->exists()) {
            Maklumat::create([
                'id_instansi' => $idSaya,
                'isi_maklumat' => Maklumat::ISI_STANDAR,
                'nama_penjabat' => $profilPenjabat?->nama_kepala,
                'nip_penjabat' => $profilPenjabat?->nip ? preg_replace('/\D/', '', $profilPenjabat->nip) : null,
                'tanggal_input' => now(),
                'status' => 'pending',
            ]);
        }

        // Pengajuan yang masih menunggu persetujuan Admin
        $pending = Maklumat::query()
            ->with('instansi')
            ->where('id_instansi', $idSaya)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        // Maklumat yang sedang berlaku (sudah disetujui)
        $aktif = Maklumat::query()
            ->with('instansi')
            ->where('id_instansi', $idSaya)
            ->where('status', 'disetujui')
            ->latest('id')
            ->first();

        // Pending di atas, lalu yang aktif
        $maklumatList = collect([$pending, $aktif])->filter()->values();

        return view('pages.instansi.maklumat.index', compact('maklumatList', 'profilPenjabat'));
    }

    /**
     * Ubah penjabat / TTD. Kalau masih ada pengajuan pending, pengajuan itu
     * yang diperbarui (tidak membuat baris baru), lalu tetap menunggu Admin.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_penjabat_baru' => ['required', 'string', 'max:255'],
            'nip_penjabat_baru' => ['required', 'digits:18', 'exists:tanda_tangan,nip'],
            'pangkat_penjabat_baru' => ['required', 'string', 'max:150'],
        ]);

        $tandaTangan = TandaTangan::findOrFail($validated['nip_penjabat_baru']);

        if (empty($tandaTangan->gambar)) {
            return back()
                ->withErrors([
                    'nip_penjabat_baru' => 'Gambar spesimen tanda tangan untuk NIP tersebut belum tersedia.',
                ])
                ->withInput();
        }

        $idInstansi = $this->currentInstansiId();

        $data = [
            'isi_maklumat' => Maklumat::ISI_STANDAR,
            'nama_penjabat' => $validated['nama_penjabat_baru'],
            'nip_penjabat' => $validated['nip_penjabat_baru'],
            'pangkat_penjabat' => $validated['pangkat_penjabat_baru'],
            'tanggal_input' => now(),
            'status' => 'pending',
        ];

        $pending = Maklumat::where('id_instansi', $idInstansi)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        if ($pending) {
            $pending->update($data);
        } else {
            Maklumat::create($data + ['id_instansi' => $idInstansi]);
        }

        return redirect()
            ->route('instansi.maklumat.index')
            ->with('success', 'Data penjabat Maklumat dikirim ke Admin untuk disetujui.');
    }
}