@props(['maklumatList'])

@php
    $aktif = $maklumatList->firstWhere('status', 'disetujui');
    $adaPending = $maklumatList->contains('status', 'pending');
@endphp

<div class="dt-card" style="margin:0;">

    <div class="dt-table-toolbar">
        <div class="dt-search">
            <i class="bi bi-search"></i>
            <input type="text" id="maklumatSearch" placeholder="Cari maklumat..." autocomplete="off">
        </div>

        <div class="d-flex gap-2">
            @if ($aktif)
                <a href="{{ route('pdf.maklumat', $aktif) }}" target="_blank"
                   class="btn-primary-custom text-decoration-none">
                    <i class="bi bi-printer me-1"></i> Cetak Maklumat
                </a>
            @endif

            <button type="button" class="btn-primary-custom"
                    data-bs-toggle="modal" data-bs-target="#modalTambahMaklumat"
                    @disabled($adaPending)
                    @if ($adaPending) title="Masih ada pengajuan yang menunggu persetujuan Admin" @endif>
                <i class="bi bi-pencil-square me-1"></i> Tambah Maklumat / Ganti TTD
            </button>
        </div>
    </div>

    <div class="dt-table-wrapper">
        <table class="dt-table" id="maklumatTable">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th class="dt-nowrap">Instansi</th>
                    <th>Maklumat</th>
                    <th class="dt-nowrap">Nama Penjabat</th>
                    <th class="dt-nowrap">Pangkat</th>
                    <th class="dt-nowrap">Tanggal Input</th>
                    <th class="text-center" style="width:150px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($maklumatList as $i => $m)
                    <tr class="maklumat-row">
                        <td>{{ $i + 1 }}</td>
                        <td class="fw-semibold">{{ $m->instansi?->nama_instansi ?? '-' }}</td>
                        <td class="dt-cell-wrap">{{ $m->isi_maklumat }}</td>
                        <td class="dt-nowrap">
                            <div>{{ $m->nama_penjabat ?? '-' }}</div>
                            <div class="text-muted small">NIP {{ $m->nip_penjabat ?? '-' }}</div>
                        </td>
                        <td>{{ $m->pangkat_penjabat ?? '-' }}</td>
                        <td class="dt-nowrap">{{ $m->tanggal_input?->translatedFormat('d F Y') ?? '-' }}</td>
                        <td>
                            <div class="dt-actions justify-content-center">
                                @if ($m->status === 'disetujui')
                                    <a href="{{ route('pdf.maklumat', $m) }}" target="_blank"
                                       class="dt-icon-btn pdf" title="Cetak Maklumat PDF">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                    </a>
                                @elseif ($m->status === 'pending')
                                    <span class="text-muted small">Menunggu persetujuan Admin</span>
                                @else
                                    <form method="POST" action="{{ route('instansi.maklumat.submit', $m) }}"
                                          data-confirm
                                          data-confirm-type="primary"
                                          data-confirm-title="Kirim Maklumat ke Admin?"
                                          data-confirm-text="Maklumat akan dikirim ke Admin untuk disetujui."
                                          data-confirm-button="Ya, Kirim">
                                        @csrf
                                        <button type="submit" class="btn-primary-custom">
                                            <i class="bi bi-send me-1"></i> Kirim ke Admin
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach

                <tr id="maklumatEmptyRow" class="{{ $maklumatList->isEmpty() ? '' : 'd-none' }}">
                    <td colspan="7">
                        <div class="dt-empty">
                            <i class="bi bi-inbox"></i>
                            <div>Belum ada data maklumat.</div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('maklumatSearch');
    const emptyRow = document.getElementById('maklumatEmptyRow');
    const rows = Array.from(document.querySelectorAll('#maklumatTable .maklumat-row'));

    searchInput.addEventListener('input', function () {
        const keyword = this.value.toLowerCase().trim();
        let shown = 0;
        rows.forEach(function (row) {
            const match = !keyword || row.textContent.toLowerCase().includes(keyword);
            row.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        emptyRow.classList.toggle('d-none', shown > 0);
    });
});
</script>
@endpush
