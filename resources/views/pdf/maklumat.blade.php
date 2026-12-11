{{--
    PDF Maklumat Pelayanan: aman untuk DomPDF, A4, latar menempel penuh di tepi atas-kiri-kanan.

    Simpan sebagai: resources/views/pdf/maklumat.blade.php (ganti isi view PDF yang lama).
    Aset di public/:
      images/maklumat/latar-maklumat-hd.jpg      (2480 px lebar = 300 dpi pada A4)
      images/lambang-batam.png
      fonts/maklumat/Poppins-SemiBold.ttf, Poppins-Medium.ttf, PlayfairDisplay-ExtraBold.ttf, Oswald-SemiBold.ttf
    Variabel: $tanggal, $jabatan, $nama, $nip, $ttd (path file atau data URI)
              opsional: $isi, $pemerintah, $judul, $logo, $latar

    Cara membaca posisi: semua angka y/ukuran memakai "piksel gambar desain" (lebar 1199 px = 210 mm),
    jadi bisa digeser dengan membandingkan ke gambar. Teks diposisikan lewat garis dasar huruf
    (bukan line-height), karena DomPDF menghitung line-height font custom secara tidak biasa.
--}}
@php
    $mm = fn ($px) => round($px * 210 / 1199, 2);                 // px desain -> mm
    $pt = fn ($px) => round($px * 210 / 1199 * 2.83465, 2);       // px desain -> pt
    $y  = fn ($tengah, $ukuran, $cap) => $mm($tengah + $cap * $ukuran / 2); // tengah huruf kapital -> garis dasar (mm)
    $f  = fn ($p) => str_replace('\\', '/', public_path($p));

    $logo  = $logo  ?? $f('images/lambang-batam.png');
    $latar = $latar ?? $f('images/maklumat/latar-maklumat-hd.jpg');
    $pemerintah = mb_strtoupper($pemerintah ?? 'Pemerintah Kota Batam');
    $judul      = mb_strtoupper($judul ?? 'Maklumat Pelayanan');

    // Isi maklumat: bawaan = 5 baris persis seperti desain. Teks lain dipecah otomatis dan diperkecil bila panjang.
    $isiTeks = trim((string) ($isi ?? ''));
    if ($isiTeks === '') {
        $baris = ['Dengan ini kami menyatakan sanggup', 'menyelenggarakan pelayanan sesuai standar pelayanan', 'yang telah ditetapkan, dan apabila tidak menepati janji ini,', 'kami siap menerima sanksi sesuai dengan ketentuan', 'peraturan perundang-undangan yang berlaku.'];
        $pxIsi = 29; $jarak = 47;
    } else {
        $pxIsi = 20;
        foreach ([29, 26.5, 24.5, 23, 21.5] as $s) {
            $cpl = (int) floor(900 / ($s * 0.62));
            if (ceil(mb_strlen($isiTeks) / $cpl) * 1.62 * $s <= 240) { $pxIsi = $s; break; }
        }
        $cpl   = (int) floor(900 / ($pxIsi * 0.62));
        $jml   = max(1, (int) ceil(mb_strlen($isiTeks) / $cpl));
        $baris = explode("\n", wordwrap($isiTeks, min($cpl, (int) ceil(mb_strlen($isiTeks) / $jml) + 6), "\n", true));
        $jarak = round(1.62 * $pxIsi, 1);
    }
    $cy0 = 590 - (count($baris) - 1) * $jarak / 2;                // blok isi berpusat di y=590 px desain
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Maklumat Pelayanan</title>
<style>
    @font-face { font-family: 'MkOswald';    font-weight: normal; font-style: normal; src: url('{{ $f('fonts/maklumat/Oswald-SemiBold.ttf') }}') format('truetype'); }
    @font-face { font-family: 'MkPlayfair';  font-weight: normal; font-style: normal; src: url('{{ $f('fonts/maklumat/PlayfairDisplay-ExtraBold.ttf') }}') format('truetype'); }
    @font-face { font-family: 'MkPoppinsSB'; font-weight: normal; font-style: normal; src: url('{{ $f('fonts/maklumat/Poppins-SemiBold.ttf') }}') format('truetype'); }
    @font-face { font-family: 'MkPoppinsMD'; font-weight: normal; font-style: normal; src: url('{{ $f('fonts/maklumat/Poppins-Medium.ttf') }}') format('truetype'); }

    @page { margin: 0; size: 210mm 229.77mm; }
    html, body { margin: 0; padding: 0; }

    .latar { position: absolute; top: 0; left: 0; width: 210.3mm; height: 229.77mm; }  /* menempel atas, kiri, kanan */
    .logo  { position: absolute; }
    .t     { position: absolute; left: 0; width: 210mm; text-align: center; white-space: nowrap; color: #0b2a6b; line-height: 0.01mm; }
    .ttd   { position: absolute; left: 0; width: 210mm; text-align: center; }
</style>
</head>
<body>
    <img class="latar" src="{{ $latar }}">
    <img class="logo" src="{{ $logo }}" style="top: {{ $mm(16) }}mm; left: {{ round((210 - $mm(160) * 254 / 335) / 2, 2) }}mm; height: {{ $mm(160) }}mm;">

    <div class="t" style="top: {{ $y(199, 40, .804) }}mm; font-family: 'MkOswald'; font-size: {{ $pt(40) }}pt; letter-spacing: 0.15mm;">{{ $pemerintah }}</div>
    <div class="t" style="top: {{ $y(318, 77, .705) }}mm; font-family: 'MkPlayfair'; font-size: {{ $pt(77) }}pt; letter-spacing: 0.2mm; color: #ffffff;">{{ $judul }}</div>

    @foreach ($baris as $i => $b)
    <div class="t" style="top: {{ $y($cy0 + $i * $jarak, $pxIsi, .692) }}mm; font-family: 'MkPoppinsSB'; font-size: {{ $pt($pxIsi) }}pt;">{{ $b }}</div>
    @endforeach

    <div class="t" style="top: {{ $y(787, 25, .687) }}mm; font-family: 'MkPoppinsMD'; font-size: {{ $pt(25) }}pt;">{{ $tanggal ?? 'Batam, ...........................' }}</div>
    <div class="t" style="top: {{ $y(820, 25, .687) }}mm; font-family: 'MkPoppinsMD'; font-size: {{ $pt(25) }}pt;">{{ $jabatan ?? 'Kepala' }}</div>
    @if (! empty($ttd))
    <div class="ttd" style="top: {{ $mm(838) }}mm;"><img src="{{ $ttd }}" style="height: {{ $mm(82) }}mm;"></div>
    @endif
    @if (! empty($nama))
    <div class="t" style="top: {{ $y(944, 25, .692) }}mm; font-family: 'MkPoppinsSB'; font-size: {{ $pt(25) }}pt;">{{ $nama }}</div>
    @endif
    <div class="t" style="top: {{ $y(976, 25, .687) }}mm; font-family: 'MkPoppinsMD'; font-size: {{ $pt(25) }}pt;">NIP. {{ $nip ?? '...........................' }}</div>
</body>
</html>
