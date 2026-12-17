@php
    $namaPemilikSk = trim((string) ($namaUnit ?? '')) ?: 'Instansi';
    // Judul keputusan memakai nama jabatan dari profil pembuat SK; fallback ke nama instansi.
    $namaKeputusan = mb_strtoupper(
        trim((string) ($kop->nama_jabatan ?? '')) ?: ($namaInstansiLevel1 ?: $namaUnit)
    );
    $unitUpper = mb_strtoupper($namaUnit);

    // Kata "PERUBAHAN" tidak dipakai lagi; judul selalu "STANDAR PELAYANAN ...".
    $awalanPerubahan = '';

    $judulPelayanan = $awalanPerubahan.'STANDAR PELAYANAN '.$unitUpper;
    $clean = fn ($html) => strip_tags($html ?? '', '<p><br><ul><ol><li><strong><b><em><i><u>');

    $komponenPenyampaian = \App\Models\KomponenPelayanan::where('kategori', 'Penyampaian')
    ->orderBy('id_komponen')->get();
    $komponenPengelolaan = \App\Models\KomponenPelayanan::where('kategori', 'Pengelolaan')
    ->orderBy('id_komponen')->get();

    $mengingat = [
        'Undang-Undang Nomor 53 Tahun 1999 tentang Pembentukan Kabupaten Pelalawan, Kabupaten Rokan Hulu, Kabupaten Rokan Hilir, Kabupaten Siak, Kabupaten Karimun, Kabupaten Natuna, Kabupaten Kuantan Singingi, dan Kota Batam (Lembaran Negara Republik Indonesia Tahun 1999 Nomor 181, Tambahan Lembaran Negara Republik Indonesia Nomor 3902) sebagaimana telah beberapa kali diubah terakhir dengan Undang-Undang Nomor 34 Tahun 2008 tentang Perubahan Ketiga atas Undang-Undang Nomor 53 Tahun 1999 tentang Pembentukan Kabupaten Pelalawan, Kabupaten Rokan Hulu, Kabupaten Rokan Hilir, Kabupaten Siak, Kabupaten Karimun, Kabupaten Natuna, Kabupaten Kuantan Singingi, dan Kota Batam (Lembaran Negara Republik Indonesia Tahun 2008 Nomor 107, Tambahan Lembaran Negara Republik Indonesia Nomor 4880)',
        'Undang-Undang Nomor 25 Tahun 2009 tentang Pelayanan Publik (Lembaran Negara Republik Indonesia Tahun 2009 Nomor 112, Tambahan Lembaran Negara Republik Indonesia Nomor 5038)',
        'Undang-Undang Nomor 23 Tahun 2014 tentang Pemerintahan Daerah (Lembaran Negara Republik Indonesia Tahun 2014 Nomor 244, Tambahan Lembaran Negara Republik Indonesia Nomor 5587) sebagaimana telah beberapa kali diubah terakhir dengan Undang-Undang Nomor 6 Tahun 2023 tentang Penetapan Peraturan Pemerintah Pengganti Undang-Undang Nomor 2 Tahun 2022 tentang Cipta Kerja menjadi Undang-Undang (Lembaran Negara Republik Indonesia Tahun 2023 Nomor 41, Tambahan Lembaran Negara Republik Indonesia Nomor 6856)',
        'Peraturan Pemerintah Nomor 18 Tahun 2016 tentang Perangkat Daerah (Lembaran Negara Republik Indonesia Tahun 2016 Nomor 114, Tambahan Lembaran Negara Republik Indonesia Nomor 5888)',
        'Peraturan Menteri Aparatur Sipil Negara dan Reformasi Birokrasi Nomor 15 Tahun 2014 tentang Pedoman Standar Pelayanan (Berita Negara Republik Indonesia Tahun 2014 Nomor 615)',
        'Peraturan Menteri Dalam Negeri Nomor 80 Tahun 2015 tentang Pembentukan Produk Hukum Daerah (Berita Negara Republik Indonesia Tahun 2015 Nomor 2036) sebagaimana telah diubah dengan Peraturan Menteri Dalam Negeri Nomor 120 Tahun 2018 tentang Perubahan atas Peraturan Menteri Dalam Negeri Nomor 80 Tahun 2015 tentang Pembentukan Produk Hukum Daerah (Berita Negara Republik Indonesia Tahun 2018 Nomor 157)',
        'Peraturan Daerah Kota Batam Nomor 1 Tahun 2014 tentang Penyelenggaraan Pelayanan Publik (Lembaran Daerah Kota Batam Tahun 2014 Nomor 1)',
    ];
    foreach ($perdaList as $p)   { $mengingat[] = $p->tentang; }
    foreach ($perwaliList as $p) { $mengingat[] = $p->tentang; }

    $itemPenyampaian = ['Persyaratan', 'Sistem, mekanisme, dan prosedur', 'Jangka waktu pelayanan', 'Biaya/tarif', 'Produk pelayanan', 'Penanganan pengaduan, saran dan masukan/apresiasi'];
    $itemPengelolaan = ['Dasar hukum', 'Sarana dan prasarana', 'Kompetensi pelaksana', 'Pengawasan internal', 'Jumlah pelaksana', 'Jaminan pelaksana', 'Jaminan keamanan dan keselamatan pelayanan', 'Evaluasi kinerja pelaksana'];
@endphp
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @font-face {
        font-family: 'Bookman Old Style';
        font-style: normal;
        font-weight: normal;
        src: url('{{ public_path('fonts/BOOKOS.TTF') }}') format('truetype');
    }
    @font-face {
        font-family: 'Bookman Old Style';
        font-style: normal;
        font-weight: bold;
        src: url('{{ public_path('fonts/BOOKOSB.TTF') }}') format('truetype');
    }
    @font-face {
        font-family: 'Bookman Old Style';
        font-style: italic;
        font-weight: normal;
        src: url('{{ public_path('fonts/BOOKOSI.TTF') }}') format('truetype');
    }
    @font-face {
        font-family: 'Bookman Old Style';
        font-style: italic;
        font-weight: bold;
        src: url('{{ public_path('fonts/BOOKOSBI.TTF') }}') format('truetype');
    }

    @page { margin: 2cm 2.5cm; }
    body, table, td, th, div, p, li { font-family: 'Bookman Old Style', 'Times', serif; font-size: 12pt; }
    body { line-height: 1.3; }
    .c { text-align:center; font-weight:bold; }
    .j { text-align: justify; }
    td { vertical-align: top; }
    .tbl { border-collapse: collapse; width:100%; }
    .tbl th { background:#9dc3e6; border:1px solid #bbb; padding:6px; }
    .tbl td { border:1px solid #ccc; padding:6px 8px; }
    .tbl tr { page-break-inside: avoid; }
    .tbl thead { display: table-header-group; }
    .grp { font-weight:bold; }
    .sk { border-collapse:collapse; border-spacing:0; width:100%; }
    .sk td { vertical-align:top; padding:0 0 6px 0; line-height:1.3; }
    .sk tr { page-break-inside: avoid; }
    .sub td { padding-bottom:2px; }
    .uraian p, .uraian ul, .uraian ol { margin:0 0 4px 0; padding:0; }
    .uraian ul, .uraian ol { padding-left:16px; }

    /* Kepala lampiran: label | titik dua | isi */
    .lamp { border-collapse:collapse; width:100%; line-height:1.25; }
    .lamp td { vertical-align:top; padding:0 0 3px 0; text-align:justify; }
</style>
</head>
<body>

@include('pdf.partials.kop')

<div class="c">
    KEPUTUSAN {{ $namaKeputusan }} KOTA BATAM<br>
    NOMOR : {{ $sk->no_sk }}<br><br>
    TENTANG<br><br>
    {{ $judulPelayanan }}<br>
    KOTA BATAM<br><br>
    {{ $namaKeputusan }} KOTA BATAM
</div>

<br>
{{-- Menimbang + Mengingat: satu tabel datar (3 kolom) supaya daftar panjang bisa pindah halaman --}}
<table class="sk">
    <tr>
        <td width="95"><b>Menimbang :</b></td>
        <td width="22">a.</td>
        <td class="j">bahwa dalam rangka mewujudkan penyelenggaraan pelayanan publik sesuai dengan asas penyelenggaraan pemerintahan yang baik dan guna mewujudkan penyelenggaraan pelayanan yang cepat, mudah dan berkualitas;</td>
    </tr>
    <tr>
        <td></td><td>b.</td>
        <td class="j">bahwa untuk memberikan pedoman penyeragaman dalam penyelenggaraan pelayanan pada {{ $namaUnit }} perlu ditetapkan standar pelayanan {{ $namaUnit }} di Lingkungan Pemerintah Kota Batam;</td>
    </tr>
    <tr>
        <td></td><td>c.</td>
        <td class="j">bahwa berdasarkan pertimbangan sebagaimana dimaksud dalam huruf a dan huruf b, perlu menetapkan Keputusan {{ $namaPemilikSk }} tentang {{ $judulPelayanan }} di Lingkungan Pemerintah Kota Batam;</td>
    </tr>
    @foreach ($mengingat as $i => $teks)
    <tr>
        <td>@if ($loop->first)<b>Mengingat :</b>@endif</td>
        <td>{{ $i + 1 }}.</td>
        <td class="j">{{ $teks }}{{ $loop->last ? '.' : ';' }}</td>
    </tr>
    @endforeach
</table>

<div class="c" style="margin:10px 0 10px;">MEMUTUSKAN :</div>

@php
    $adaPencabutan = $sk->jenis_sk === 'Menggantikan SK Sebelumnya' && $sk->no_sk_sebelumnya;
@endphp

{{--
    Tabel diktum dibuat datar (4 kolom: label | nomor | huruf | isi) supaya setiap
    butir adalah baris kecil dan bisa terbelah antar halaman. Baris pertama hanya
    mengunci lebar kolom untuk DomPDF.
--}}
<table class="sk">
    <tr>
        <td width="100" style="padding:0; font-size:1px; line-height:1px;"></td>
        <td width="26" style="padding:0; font-size:1px; line-height:1px;"></td>
        <td width="26" style="padding:0; font-size:1px; line-height:1px;"></td>
        <td style="padding:0; font-size:1px; line-height:1px;"></td>
    </tr>

    <tr>
        <td><b>Menetapkan :</b></td>
        <td colspan="3" class="j">{{ $judulPelayanan }} DI LINGKUNGAN PEMERINTAH KOTA BATAM.</td>
    </tr>
    <tr>
        <td><b>KESATU :</b></td>
        <td colspan="3" class="j">Standar Pelayanan {{ $namaUnit }} sebagaimana tercantum dalam Lampiran Keputusan ini.</td>
    </tr>
    <tr>
        <td><b>KEDUA :</b></td>
        <td colspan="3" class="j">Standar pelayanan yang dimaksud pada DIKTUM KESATU mempunyai komponen standar pelayanan sebagaimana diatur dalam Undang-Undang Nomor 25 Tahun 2009, dalam peraturan tersebut komponen standar pelayanan dibedakan menjadi 2 bagian.</td>
    </tr>

    {{-- KETIGA --}}
    <tr class="sub">
        <td><b>KETIGA :</b></td>
        <td colspan="3" class="j">Komponen standar pelayanan sebagaimana dimaksud pada DIKTUM KEDUA, sebagai berikut:</td>
    </tr>
    <tr class="sub">
        <td></td>
        <td>1.</td>
        <td colspan="2" class="j">Komponen standar pelayanan yang terkait dengan proses penyampaian (<i>Service point</i>) meliputi;</td>
    </tr>
    @foreach ($itemPenyampaian as $teks)
    <tr class="sub">
        <td></td><td></td>
        <td>{{ chr(97 + $loop->index) }}.</td>
        <td class="j">{{ $teks }}</td>
    </tr>
    @endforeach
    <tr class="sub">
        <td></td>
        <td style="padding-top:4px;">2.</td>
        <td colspan="2" class="j" style="padding-top:4px;">Komponen standar pelayanan yang terkait dengan proses pengelolaan pelayanan (<i>Manufacturing</i>) meliputi;</td>
    </tr>
    @foreach ($itemPengelolaan as $teks)
    <tr class="sub">
        <td></td><td></td>
        <td>{{ chr(97 + $loop->index) }}.</td>
        <td class="j">{{ $teks }}{{ $loop->last ? '.' : '' }}</td>
    </tr>
    @endforeach

    {{-- KEEMPAT --}}
    <tr class="sub">
        <td style="padding-top:6px;"><b>KEEMPAT :</b></td>
        <td colspan="3" class="j" style="padding-top:6px;">Jenis standar pelayanan yang ada di {{ $namaUnit }} di Lingkungan Pemerintah Kota Batam, sebagai berikut:</td>
    </tr>
    @forelse ($layananList as $i => $l)
    <tr class="sub">
        <td></td>
        <td>{{ $i + 1 }}.</td>
        <td colspan="2" class="j">{{ mb_strtoupper($l->nama_layanan) }}</td>
    </tr>
    @empty
    <tr class="sub">
        <td></td>
        <td colspan="3"><i>(belum ada layanan yang diinput)</i></td>
    </tr>
    @endforelse

    <tr>
        <td style="padding-top:6px;"><b>KELIMA :</b></td>
        <td colspan="3" class="j" style="padding-top:6px;">Bentuk/Format Surat sebagaimana dimaksud pada DIKTUM KEEMPAT sesuai dengan format pada lampiran atau peraturan perundang-undangan yang berlaku.</td>
    </tr>
    @if ($adaPencabutan)
    <tr>
        <td><b>KEENAM :</b></td>
        <td colspan="3" class="j">Pada saat Keputusan ini mulai berlaku, Keputusan {{ $namaPemilikSk }} Kota Batam Nomor {{ $sk->no_sk_sebelumnya }} dicabut dan dinyatakan tidak berlaku.</td>
    </tr>
    @endif
    <tr>
        <td><b>{{ $adaPencabutan ? 'KETUJUH' : 'KEENAM' }} :</b></td>
        <td colspan="3" class="j">Keputusan ini mulai berlaku pada tanggal ditetapkan.</td>
    </tr>
</table>

@include('pdf.partials.ttd')

{{-- ============ LAMPIRAN PER LAYANAN ============ --}}
@foreach ($layananList as $i => $l)
@php
    $judulLampiran = $awalanPerubahan
        .'STANDAR PELAYANAN (SP) '.mb_strtoupper($l->nama_layanan)
        .' KOTA BATAM TAHUN '.$sk->tanggal_sk->format('Y');

    // Judul panjang: blok kepala dilebarkan lagi.
    $lebarKosong = mb_strlen($judulLampiran) > 90 ? 30 : 40;
@endphp
<div style="page-break-before: always;">
    <table width="100%" style="border-collapse:collapse;">
        <tr>
            <td width="{{ $lebarKosong }}%"></td>
            <td width="{{ 100 - $lebarKosong }}%" align="left" valign="top">
                <table class="lamp" width="100%">
                    <tr style="font-weight:bold;">
                        <td width="80" align="left" style="text-align:left;">LAMPIRAN</td>
                        <td width="14" align="left" style="text-align:left;">:</td>
                        <td>KEPUTUSAN {{ mb_strtoupper($namaPemilikSk) }}</td>
                    </tr>
                    <tr>
                        <td align="left" style="text-align:left;">NOMOR</td>
                        <td align="left" style="text-align:left;">:</td>
                        <td>{{ $sk->no_sk }}</td>
                    </tr>
                    <tr>
                        <td align="left" style="text-align:left;">TENTANG</td>
                        <td align="left" style="text-align:left;">:</td>
                        <td>{{ $judulLampiran }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <br>
    <div class="c">{{ $awalanPerubahan }}STANDAR PELAYANAN (SP)<br>{{ mb_strtoupper($l->nama_layanan) }}</div>
    <br>

        @php($komponenMap = $l->komponenMap())
    <table class="tbl">
        <thead>
            <tr><th width="30">NO</th><th width="150">KOMPONEN</th><th>URAIAN</th></tr>
        </thead>
        <tbody>

        <tr><td colspan="3" class="grp">PENYAMPAIAN LAYANAN</td></tr>
        @foreach ($komponenPenyampaian as $komponen)
        <tr>
            <td align="center">{{ $loop->iteration }}</td>
            <td>{{ $komponen->nama_komponen }}</td>
            <td class="uraian">{!! $clean($komponenMap[$komponen->id_komponen] ?? '') !!}</td>
        </tr>
        @endforeach

        <tr><td colspan="3" class="grp">PENGELOLAAN PELAYANAN</td></tr>
        @foreach ($komponenPengelolaan as $komponen)
        <tr>
            <td align="center">{{ $loop->iteration }}</td>
            <td>{{ $komponen->nama_komponen }}</td>
            <td class="uraian">{!! $clean($komponenMap[$komponen->id_komponen] ?? '') !!}</td>
        </tr>
        @endforeach
        </tbody>
    </table>

    @include('pdf.partials.ttd')
</div>
@endforeach

</body>
</html>
