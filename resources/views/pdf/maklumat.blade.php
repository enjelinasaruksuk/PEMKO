{{--
    PDF Maklumat Pelayanan: aman untuk DomPDF, bisa menyesuaikan kertas dan keperluan cetak.

    Simpan sebagai: resources/views/pdf/maklumat.blade.php
    Aset di public/:
      images/maklumat/latar-maklumat-hd.jpg      (2480 px lebar)
      images/lambang-batam.png
      fonts/maklumat/Poppins-SemiBold.ttf, Poppins-Medium.ttf, PlayfairDisplay-ExtraBold.ttf, Oswald-SemiBold.ttf

    Data       : $tanggal, $instansi (nama instansi; baris di bawah tanggal), $nama, $pangkat, $nip, $ttd (path file / data URI); opsional $isi, $pemerintah, $judul, $logo, $latar

    OPSI CETAK (semua opsional; tanpa opsi = halaman pas seukuran poster 210 x 229,77 mm)
      $kertas      : 'poster' (bawaan) | 'a5' | 'a4' | 'a3' | 'a2' | 'a1' | 'a0' | 'f4' | 'letter'
      $orientasi   : 'portrait' (bawaan) | 'landscape'   (hanya untuk kertas selain 'poster')
      $posisi      : 'atas' (bawaan) | 'tengah'          (letak poster bila kertas lebih besar dari poster)
      $lebarPoster : lebar poster dalam mm bila $kertas = 'poster' (bawaan 210; mis. 420 untuk poster 2x lebih besar)
      $bleed       : mm area lebih untuk dipotong percetakan (hanya $kertas = 'poster'; umumnya 3)
      $tandaPotong : true = beri tanda potong di sudut (hanya $kertas = 'poster'; ruang tambahan 8 mm)
      $warnaKertas : warna sisa kertas (bawaan putih)

    Semua angka y/ukuran di bawah memakai "piksel gambar desain" (lebar 1199 px). Teks diposisikan
    lewat garis dasar huruf, bukan line-height, karena DomPDF menghitung line-height font custom secara tidak biasa.
--}}
@php
    // ---------- ukuran halaman dan skala ----------
    $ukuranKertas = ['a5' => [148, 210], 'a4' => [210, 297], 'a3' => [297, 420], 'a2' => [420, 594], 'a1' => [594, 841], 'a0' => [841, 1189], 'f4' => [215, 330], 'letter' => [216, 279]];
    $kertas = strtolower((string) ($kertas ?? 'poster'));
    $rasio  = 1312 / 1199;                                    // tinggi / lebar poster
    $bleed  = $kertas === 'poster' ? max(0.0, min(10.0, (float) ($bleed ?? 0))) : 0.0;
    $slug   = ($kertas === 'poster' && ! empty($tandaPotong)) ? 8.0 : 0.0;

    if ($kertas === 'poster') {
        $W = max(50.0, (float) ($lebarPoster ?? 210)); $tw = $W; $th = $W * $rasio;
    } else {
        [$tw, $th] = $ukuranKertas[$kertas] ?? $ukuranKertas['a4'];
        if (($orientasi ?? 'portrait') === 'landscape') { [$tw, $th] = [$th, $tw]; }
        $W = min($tw, $th / $rasio);                          // poster muat penuh dalam kertas
    }
    $H   = $W * $rasio;
    $ox  = ($tw - $W) / 2;
    $oy  = ($posisi ?? 'atas') === 'tengah' ? ($th - $H) / 2 : 0;
    $off = $bleed + $slug;                                    // jarak tepi halaman ke bidang potong
    $pageW = $tw + 2 * $off; $pageH = $th + 2 * $off;
    $Wd  = $W + 2 * $bleed;                                   // lebar desain (diperbesar utk bleed)
    $k   = $Wd / 1199;                                        // mm per piksel desain
    $X0  = $off + $ox - $bleed; $Y0 = $off + $oy - $bleed;    // pojok kiri-atas desain pada halaman

    $mm = fn ($px) => round($px * $k, 2);
    $pt = fn ($px) => round($px * $k * 2.83465, 2);
    $ya = fn ($px) => round($Y0 + $px * $k, 2);                                  // posisi atas biasa
    $y  = fn ($tengah, $ukuran, $cap) => round($Y0 + ($tengah + $cap * $ukuran / 2) * $k, 2); // garis dasar
    $f  = fn ($p) => str_replace('\\', '/', public_path($p));

    $logo  = $logo  ?? $f('images/lambang-batam.png');
    $latar = $latar ?? $f('images/maklumat/latar-maklumat-hd.jpg');
    $pemerintah = mb_strtoupper($pemerintah ?? 'Pemerintah Kota Batam');
    $judul      = mb_strtoupper($judul ?? 'Maklumat Pelayanan');

    // ---------- isi maklumat ----------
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
    $cy0 = 556 - (count($baris) - 1) * $jarak / 2;

    // ---------- tanda potong ----------
    $garis = [];
    if ($slug > 0) {
        $g = $bleed + 1; $L = 6;
        foreach ([$off, $off + $tw] as $x) {
            foreach ([$off, $off + $th] as $yy) {
                $kiri = $x === $off; $atas = $yy === $off;
                $garis[] = [$kiri ? $x - $g - $L : $x + $g, $yy - 0.125, $L, 0.25];
                $garis[] = [$x - 0.125, $atas ? $yy - $g - $L : $yy + $g, 0.25, $L];
            }
        }
    }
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

    @page { margin: 0; size: {{ round($pageW, 2) }}mm {{ round($pageH, 2) }}mm; }
    html, body { margin: 0; padding: 0; background: {{ $warnaKertas ?? '#ffffff' }}; }

    .latar { position: absolute; }
    .logo  { position: absolute; }
    .t     { position: absolute; text-align: center; white-space: nowrap; color: #0b2a6b; line-height: 0.01mm; }
    .ttd   { position: absolute; text-align: center; }
</style>
</head>
<body>
    <img class="latar" src="{{ $latar }}" style="left: {{ round($X0, 2) }}mm; top: {{ round($Y0, 2) }}mm; width: {{ round($Wd + 0.3, 2) }}mm; height: {{ round($Wd * $rasio, 2) }}mm;">
    <img class="logo" src="{{ $logo }}" style="top: {{ $ya(12) }}mm; left: {{ round($X0 + ($Wd - $mm(152) * 254 / 335) / 2, 2) }}mm; height: {{ $mm(152) }}mm;">

    <div class="t" style="left: {{ round($X0, 2) }}mm; width: {{ round($Wd, 2) }}mm; top: {{ $y(187, 34, .804) }}mm; font-family: 'MkOswald'; font-size: {{ $pt(34) }}pt; letter-spacing: {{ $mm(0.85) }}mm;">{{ $pemerintah }}</div>
    <div class="t" style="left: {{ round($X0, 2) }}mm; width: {{ round($Wd, 2) }}mm; top: {{ $y(284, 77, .705) }}mm; font-family: 'MkPlayfair'; font-size: {{ $pt(77) }}pt; letter-spacing: {{ $mm(1.14) }}mm; color: #ffffff;">{{ $judul }}</div>

    @foreach ($baris as $i => $b)
    <div class="t" style="left: {{ round($X0, 2) }}mm; width: {{ round($Wd, 2) }}mm; top: {{ $y($cy0 + $i * $jarak, $pxIsi, .692) }}mm; font-family: 'MkPoppinsSB'; font-size: {{ $pt($pxIsi) }}pt;">{{ $b }}</div>
    @endforeach

    @php
        // Blok tanda tangan: tanggal, NAMA INSTANSI (1-2 baris), TTD, lalu NAMA / PANGKAT / NIP.
        // Nama instansi panjang otomatis diperkecil, lalu dipecah 2 baris, supaya tidak menabrak latar.
        $namaInstansi = trim((string) ($instansi ?? $jabatan ?? ''));
        $ukTtd = 25; $barisInstansi = [];
        if ($namaInstansi !== '') {
            foreach ([25, 23, 21] as $uk) {
                $ukTtd = $uk;
                if (mb_strlen($namaInstansi) <= (int) floor(860 / ($uk * 0.6))) { $barisInstansi = [$namaInstansi]; break; }
            }
            if (! $barisInstansi) {
                $barisInstansi = array_slice(explode("\n", wordwrap($namaInstansi, (int) ceil(mb_strlen($namaInstansi) / 2) + 4, "\n", true)), 0, 2);
            }
        }
        $jarakTtd = round(1.24 * $ukTtd, 1);
        $yTgl     = 757;
        $ttdAtas  = $yTgl + $jarakTtd * count($barisInstansi) + 16;
        $ttdTinggi = count($barisInstansi) > 1 ? 64 : 84;
        $yMulai   = $ttdAtas + $ttdTinggi + 25;

        // TTD otomatis: (1) latar putih/terang dijadikan transparan, (2) tepi kosong dipotong, (3) gambar kecil
        // diperhalus ke ukuran dasar dan gambar besar diperkecil, (4) dimuat ke kotak "sedang"
        // ($ttdKotakW x $ttdTinggi px desain) dengan proporsi tetap. Berlaku untuk path file maupun data URI.
        // Bila GD tidak ada atau gambar rusak: dipakai ukuran lama (tinggi tetap).
        $ttdKotakW = 340; $ttdSrc = ''; $gayaTtd = 'height: ' . $mm($ttdTinggi) . 'mm;'; $tw = 0; $th = $ttdTinggi;
        if (! empty($ttd)) {
            $ttdSrc = $ttd;
            $mentah = str_starts_with($ttd, 'data:') ? base64_decode(substr($ttd, (int) strpos($ttd, ',') + 1), true) : @file_get_contents($ttd);
            $gb = ($mentah && function_exists('imagecreatefromstring')) ? @imagecreatefromstring($mentah) : false;
            if ($gb) {
                imagepalettetotruecolor($gb);
                if (imagesx($gb) > 700) { $kecil = imagescale($gb, 700, -1, IMG_BILINEAR_FIXED); if ($kecil) { imagedestroy($gb); $gb = $kecil; } }
                imagealphablending($gb, false); imagesavealpha($gb, true);
                $gw = imagesx($gb); $gh = imagesy($gb);
                $adaAlpha = false;                                   // sudah transparan? (cek sampel piksel)
                for ($yy = 0; $yy < $gh && ! $adaAlpha; $yy += 2) {
                    for ($xx = 0; $xx < $gw; $xx += 2) { if ((imagecolorat($gb, $xx, $yy) >> 24) & 0x7F) { $adaAlpha = true; break; } }
                }
                $bx0 = $gw; $by0 = $gh; $bx1 = -1; $by1 = -1;
                for ($yy = 0; $yy < $gh; $yy++) {
                    for ($xx = 0; $xx < $gw; $xx++) {
                        $c = imagecolorat($gb, $xx, $yy);
                        $al = ($c >> 24) & 0x7F; $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $bl = $c & 0xFF;
                        if (! $adaAlpha) {                           // latar putih -> transparan (goresan gelap tetap)
                            $t = max(0, min(1, (240 - (0.299 * $r + 0.587 * $g + 0.114 * $bl)) / 90));
                            $al = (int) round(127 * (1 - $t));
                            imagesetpixel($gb, $xx, $yy, ($al << 24) | ($r << 16) | ($g << 8) | $bl);
                        }
                        if ($al < 100) { $bx0 = min($bx0, $xx); $bx1 = max($bx1, $xx); $by0 = min($by0, $yy); $by1 = max($by1, $yy); }
                    }
                }
                if ($bx1 >= $bx0 && $by1 >= $by0) {                   // potong tepi kosong
                    $potong = imagecrop($gb, ['x' => max(0, $bx0 - 2), 'y' => max(0, $by0 - 2), 'width' => min($gw, $bx1 - $bx0 + 5), 'height' => min($gh, $by1 - $by0 + 5)]);
                    if ($potong) { imagedestroy($gb); $gb = $potong; imagealphablending($gb, false); imagesavealpha($gb, true); }
                }
                $gw = imagesx($gb); $gh = imagesy($gb);
                if ($gw < 400) {                                      // terlalu kecil: perhalus ke 400 px
                    $besar = imagescale($gb, 400, -1, IMG_BICUBIC);
                    if ($besar) { imagedestroy($gb); $gb = $besar; imagealphablending($gb, false); imagesavealpha($gb, true); $gw = imagesx($gb); $gh = imagesy($gb); }
                }
                ob_start(); imagepng($gb, null, 6); $png = ob_get_clean(); imagedestroy($gb);
                if ($png && $gw > 0 && $gh > 0) {
                    $ttdSrc = 'data:image/png;base64,' . base64_encode($png);
                    $skala = min($ttdKotakW / $gw, $ttdTinggi / $gh);
                    $tw = $gw * $skala; $th = $gh * $skala;
                    $gayaTtd = 'width: ' . $mm($tw) . 'mm; height: ' . $mm($th) . 'mm;';
                }
            }
        }
        $barisTtd = [
            ['teks' => $nama ?? '', 'font' => 'MkPoppinsSB', 'cap' => .692],
        ];
        if ($tampilkanDetailPenjabat ?? true) {
            $barisTtd[] = ['teks' => $pangkat ?? '', 'font' => 'MkPoppinsMD', 'cap' => .687];
            $barisTtd[] = ['teks' => 'NIP. ' . ($nip ?? '...........................'), 'font' => 'MkPoppinsMD', 'cap' => .687];
        }
        $barisTtd = array_values(array_filter($barisTtd, fn ($b) => trim((string) $b['teks']) !== ''));
    @endphp
    <div class="t" style="left: {{ round($X0, 2) }}mm; width: {{ round($Wd, 2) }}mm; top: {{ $y($yTgl, $ukTtd, .687) }}mm; font-family: 'MkPoppinsMD'; font-size: {{ $pt($ukTtd) }}pt;">{{ $tanggal ?? 'Batam, ...........................' }}</div>
    @foreach ($barisInstansi as $i => $bi)
    <div class="t" style="left: {{ round($X0, 2) }}mm; width: {{ round($Wd, 2) }}mm; top: {{ $y($yTgl + $jarakTtd * ($i + 1), $ukTtd, .687) }}mm; font-family: 'MkPoppinsMD'; font-size: {{ $pt($ukTtd) }}pt;">{{ $bi }}</div>
    @endforeach
    @if ($ttdSrc)
    <div class="ttd" style="left: {{ round($X0, 2) }}mm; width: {{ round($Wd, 2) }}mm; top: {{ $ya($ttdAtas + ($ttdTinggi - $th) / 2) }}mm;"><img src="{{ $ttdSrc }}" style="{{ $gayaTtd }}"></div>
    @endif
    @foreach ($barisTtd as $i => $b)
    <div class="t" style="left: {{ round($X0, 2) }}mm; width: {{ round($Wd, 2) }}mm; top: {{ $y($yMulai + $i * $jarakTtd, $ukTtd, $b['cap']) }}mm; font-family: '{{ $b['font'] }}'; font-size: {{ $pt($ukTtd) }}pt;">{{ $b['teks'] }}</div>
    @endforeach
</body>
</html>
