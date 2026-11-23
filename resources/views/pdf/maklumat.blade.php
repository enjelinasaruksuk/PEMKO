<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 1.7cm 2cm; }
        body { font-family: Arial, sans-serif; font-size: 12pt; line-height: 1.5; }
        .header { width: 100%; border-collapse: collapse; }
        .header td { vertical-align: middle; }
        .header-title { text-align: center; font-size: 16pt; line-height: 1.2; }
        .header-crest { width: 66px; height: 92px; }
        .header-logos { width: 205px; height: auto; }
        .ornament { width: 100%; margin: 22px 0 16px; border-collapse: collapse; }
        .ornament-line { width: 48%; border-top: 1px solid #1b2c52; }
        .ornament-center { width: 4%; padding: 0 8px; }
        .ornament-center span { display: block; width: 8px; height: 8px; margin: auto; border: 1px solid #1b2c52; }
        .title { color: #14284f; text-align: center; font-family: "Times New Roman", serif; font-size: 27pt; font-weight: bold; margin: 22px 0; }
        .content-title { text-align: center; margin: 26px 0 20px; font-size: 13pt; }
        .statements { margin: 0; padding-left: 22px; font-weight: bold; text-align: justify; }
        .statements li { padding-left: 2px; margin-bottom: 10px; }
        .signature { width: 100%; margin: 72px auto 0; text-align: center; page-break-inside: avoid; }
        .signature-space { height: 160px; margin: 0; }
    </style>
</head>

<body>
    <table class="header">
        <tr>
            <td width="18%" align="left">
                <img class="header-crest" src="{{ $logoPemko }}" alt="Lambang Kota Batam">
            </td>
            <td width="47%" class="header-title">
                {{ mb_strtoupper($namaInstansiLevel1) }}<br>
                KOTA BATAM
            </td>
            <td width="35%" align="right">
                <img class="header-logos" src="{{ $logoLayanan }}" alt="BerAKHLAK dan Bangga Melayani Bangsa">
            </td>
        </tr>
    </table>

    <table class="ornament" aria-hidden="true">
        <tr><td class="ornament-line"></td><td class="ornament-center"><span></span></td><td class="ornament-line"></td></tr>
    </table>

    <div class="title">MAKLUMAT PELAYANAN</div>

    <table class="ornament" aria-hidden="true">
        <tr><td class="ornament-line"></td><td class="ornament-center"><span></span></td><td class="ornament-line"></td></tr>
    </table>

    <div class="content-title">DENGAN INI KAMI MENYATAKAN:</div>
    <ol class="statements">
        <li>MEMBERIKAN PELAYANAN SESUAI DENGAN STANDAR PELAYANAN.</li>
        <li>MELAKUKAN PERBAIKAN SECARA BERKELANJUTAN;</li>
        <li>APABILA TIDAK MENEPATI JANJI, KAMI SIAP MENERIMA SANKSI DAN/ATAU MEMBERIKAN KOMPENSASI SESUAI DENGAN PERATURAN PERUNDANG-UNDANGAN YANG BERLAKU.</li>
    </ol>

    <div class="signature">
        Batam, {{ now()->translatedFormat('d F Y') }}<br>
        <strong>{{ $jabatanPejabat }},</strong>
        <div class="signature-space">
            @if ($ttd)
            <img src="{{ $ttd }}" style="height:65px; margin-top:55px;" alt="Tanda tangan pejabat">
            @endif
        </div>
        <strong>{{ $namaPejabat }}</strong>
    </div>
</body>

</html>