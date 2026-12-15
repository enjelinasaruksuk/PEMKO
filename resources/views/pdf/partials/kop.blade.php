@php
$namaKop = $kop->instansi?->induk?->nama_instansi
?: ($kop->instansi?->nama_instansi ?: ($kop->nama_jabatan ?: $kop->nama_unit));

$jabatanKop = mb_strtoupper($namaKop);
$logoSrc = ($logoSk ?? null) ?: ($logo ?? null);

if (empty($logoSrc)) {
$logoSrc = public_path('images/logobatam.jpg');
}

// Kata "Jalan" dibakukan; kalau alamat sudah diawali "Jalan"/"Jl.", dibuang dulu agar tidak dobel.
$jalan = trim(preg_replace('/^\s*(jalan|jl\.?)\s+/i', '', (string) $kop->alamat));
$kodePos = trim((string) ($kop->kode_pos ?? ''));
$telepon = trim((string) ($kop->telepon ?? ''));
$faksimile = trim((string) ($kop->faksimile ?? ''));
$website = trim((string) ($kop->website ?? ''));
$email = trim((string) ($kop->email ?? ''));

// Baris 1: Jalan ..., Kode Pos ...,
$baris1 = [];
if ($jalan !== '')   { $baris1[] = 'Jalan '.$jalan; }
if ($kodePos !== '') { $baris1[] = 'Kode Pos '.$kodePos; }

// Baris 2: Telepon ..., Faksimile ...,
$baris2 = [];
if ($telepon !== '')   { $baris2[] = 'Telepon '.$telepon; }
if ($faksimile !== '') { $baris2[] = 'Faksimile '.$faksimile; }

// Baris 3: Laman ..., Pos-el ...
$baris3 = [];
if ($website !== '') { $baris3[] = 'Laman '.$website; }
if ($email !== '')   { $baris3[] = 'Pos-el '.$email; }
@endphp

<table width="100%" style="border-collapse:collapse; table-layout:fixed;">
    <tr>
        {{-- kolom kiri & kanan SAMA lebar supaya teks tepat di tengah halaman --}}
        <td width="18%" align="left" valign="middle" style="padding-left:4px;">
            @if ($logoSrc)
            <img src="{{ $logoSrc }}" style="display:block; width:auto; height:92px; max-width:92px; object-fit:contain;">
            @endif
        </td>

        <td width="64%" align="center" valign="middle" style="font-family:'Bookman Old Style', serif; padding-left:8px; padding-right:8px; text-align:center;">
            <div style="font-size:14pt; line-height:1.15;">PEMERINTAH KOTA BATAM</div>
            <div style="font-size:16pt; font-weight:bold; line-height:1.15; margin:2px 0 4px;">{{ $jabatanKop }}</div>

            @if (count($baris1))
            <div style="font-size:9pt; line-height:1.3;">{{ implode(', ', $baris1) }}{{ count($baris2) || count($baris3) ? ',' : '' }}</div>
            @endif
            @if (count($baris2))
            <div style="font-size:9pt; line-height:1.3;">{{ implode(', ', $baris2) }}{{ count($baris3) ? ',' : '' }}</div>
            @endif
            @if (count($baris3))
            <div style="font-size:9pt; line-height:1.3;">{{ implode(', ', $baris3) }}</div>
            @endif
        </td>

        <td width="18%"></td>
    </tr>
</table>

{{-- garis ganda: tebal di atas, tipis di bawah --}}
<div style="border-top:3px solid #000; border-bottom:1px solid #000; height:2px; margin:6px 0 14px;"></div>