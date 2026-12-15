@php
    // Nama jabatan penandatangan (sudah termasuk "Plt." bila PLT, disimpan saat SK disetujui).
    // Draf/preview belum punya snapshot, jadi fallback ke nama instansi level 1.
    $jabatanTtd = trim((string) ($sk->ttd_jabatan ?? '')) ?: ($namaInstansiLevel1 ?? '');

    // Khusus Sekretariat Daerah (Sekda): hanya nama, tanpa pangkat dan NIP.
    $hanyaNama = \Illuminate\Support\Str::contains(
        mb_strtolower((string) ($namaInstansiLevel1 ?? '')),
        'sekretariat daerah'
    );
@endphp

<table width="100%" style="margin-top:20px; border-collapse:collapse; page-break-inside:avoid;">
    <tr>
        {{-- kolom kiri kosong: makin besar angkanya, blok TTD makin ke kanan --}}
        <td width="60%"></td>

        <td width="40%" align="left" valign="top" style="text-align:left; line-height:1.2;">
            Ditetapkan di Batam<br>
            Pada tanggal {{ $sk->tanggal_sk->translatedFormat('d F Y') }}<br>

            <div style="margin-top:6px; font-weight:bold; text-align:left;">
                {{ mb_strtoupper($jabatanTtd) }},
            </div>

            {{-- gambar TTD rata kiri, sejajar dengan teks; tinggi area dan gambar diperbesar --}}
            <div style="height:110px; margin:0; text-align:center;">
                @if (!empty($ttd))
                    <img src="{{ $ttd }}" style="height:105px;">
                @endif
            </div>

            <b><u>{{ $sk->ttd_nama }}</u></b>
            @unless ($hanyaNama)
                <br>
                {{ $sk->ttd_pangkat }}<br>
                NIP. {{ $sk->ttd_nip }}
            @endunless
        </td>
    </tr>
</table>