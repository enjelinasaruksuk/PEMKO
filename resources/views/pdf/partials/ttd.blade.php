<table width="100%" style="margin-top:20px; border-collapse:collapse; page-break-inside:avoid;">
    <tr>
        <td width="55%"></td>
        <td width="45%" align="center" valign="top" style="line-height:1.2;">
            Ditetapkan di Batam<br>
            Pada tanggal {{ $sk->tanggal_sk->translatedFormat('d F Y') }}<br>

            <div style="margin-top:6px; font-weight:bold;">
                {{ mb_strtoupper($namaInstansiLevel1) }},
            </div>

            <div style="height:54px; margin:0;">
                @if (!empty($ttd))
                    <img src="{{ $ttd }}" style="height:48px;">
                @endif
            </div>

            <b><u>{{ $sk->ttd_nama }}</u></b><br>
            {{ $sk->ttd_pangkat }}<br>
            NIP. {{ $sk->ttd_nip }}
        </td>
    </tr>
</table>