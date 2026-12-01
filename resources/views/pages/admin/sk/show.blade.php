@extends('layouts.admin')
@section('title', 'Pemeriksaan SK')

@section('content')
<div class="sk-page">
    <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="sk-page-title mb-1">Pemeriksaan Draf SK</h1>
            <p class="sk-page-subtitle mb-0">
                {{ $sk->instansi?->nama_instansi }} · SK {{ $sk->no_sk }}
            </p>
        </div>
        <a href="{{ route('admin.sk.index') }}" class="btn btn-light btn-sm rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <section class="sk-main-card mb-4">
        <div class="sk-section-header">
            <div>
                <h2 class="sk-section-title">Informasi SK</h2>
                <p class="sk-section-description">Periksa data dan seluruh komponen layanan sebelum meneruskan.</p>
            </div>
            <a href="{{ route('admin.sk.preview', $sk) }}" target="_blank" class="btn btn-outline-primary">
                <i class="bi bi-file-earmark-pdf me-1"></i> Pratinjau draf
            </a>
        </div>
        <div class="table-responsive px-4 pb-4">
            <table class="table table-bordered align-middle mb-4">
                <tbody>
                    <tr><th style="width:25%">Pemilik SK</th><td>{{ $sk->instansi?->nama_instansi }}</td></tr>
                    <tr><th>Nomor SK</th><td>{{ $sk->no_sk }}</td></tr>
                    <tr><th>Tanggal SK</th><td>{{ $sk->tanggal_sk?->format('d/m/Y') }}</td></tr>
                    <tr><th>Jenis SK</th><td>{{ $sk->jenis_sk }} @if($sk->no_sk_sebelumnya) ({{ $sk->no_sk_sebelumnya }}) @endif</td></tr>
                </tbody>
            </table>

            @php
                $semuaKomponen = \App\Models\KomponenPelayanan::orderBy('kategori')->orderBy('id_komponen')->get();
            @endphp

            @forelse ($sk->pelayanan as $layanan)
                @php
                    $layanan->loadMissing('details');
                    $komponenMap = $layanan->komponenMap();
                @endphp
                <h3 class="h5 text-primary mt-4">{{ $layanan->nama_layanan }}</h3>
                <table class="table table-bordered align-top">
                    <thead class="table-light"><tr><th style="width:35%">Komponen</th><th>Uraian</th></tr></thead>
                    <tbody>
                        @foreach ($semuaKomponen as $komponen)
                            <tr>
                                <th>{{ $komponen->nama_komponen }}</th>
                                @php($value = trim(strip_tags($komponenMap[$komponen->id_komponen] ?? '')))
                                <td>
                                    @if ($value !== '')
                                        {!! nl2br(e($value)) !!}
                                    @else
                                        <span class="text-muted">Belum diisi</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @empty
                <div class="alert alert-warning">SK ini belum memiliki layanan terpilih.</div>
            @endforelse
        </div>
    </section>

    @if ($sk->review_status === \App\Models\Sk::REVIEW_PENDING_INSTANSI && $sk->destination_unavailable)
        <div class="alert alert-warning">
            Tujuan nonaktif / tanpa akun aktif. SK belum dapat diproses oleh instansi tujuan. Kembalikan SK ke unit dengan pesan yang menjelaskan kondisi ini.
        </div>
    @endif

    <section class="sk-main-card">
        <div class="sk-section-header">
            <div>
                <h2 class="sk-section-title">Keputusan Pemeriksaan</h2>
                <p class="sk-section-description">Kirim pesan perbaikan melalui percakapan atau setujui dan teruskan SK ke Instansi.</p>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-end gap-2 px-4 pb-4">
            @if ($sk->review_status === \App\Models\Sk::REVIEW_NEEDS_CHANGES)
                <button type="button" class="btn btn-outline-primary"
                        data-bs-toggle="modal" data-bs-target="#skConversation{{ $sk->id }}">
                    <i class="bi bi-chat-left-text me-1"></i> Buka Percakapan
                </button>
                <span class="text-muted align-self-center">SK menunggu balasan Unit Pelayanan.</span>
            @elseif ($sk->review_status === \App\Models\Sk::REVIEW_PENDING_INSTANSI && $sk->destination_unavailable)
                <button type="button" class="btn btn-outline-danger"
                        data-bs-toggle="modal" data-bs-target="#skConversation{{ $sk->id }}">
                    <i class="bi bi-arrow-return-left me-1"></i> Kirim pesan & kembalikan ke unit
                </button>
            @else
                <button type="button" class="btn btn-outline-danger"
                        data-bs-toggle="modal" data-bs-target="#skConversation{{ $sk->id }}">
                    <i class="bi bi-arrow-return-left me-1"></i> Kirim Pesan Perbaikan
                </button>
                <form method="POST" action="{{ route('admin.sk.forward', $sk) }}">
                    @csrf
                    @method('PUT')
                    <button type="submit" class="btn-primary-custom">
                        <i class="bi bi-send me-1"></i> Sesuai, teruskan ke Instansi
                    </button>
                </form>
            @endif
        </div>
    </section>
    <x-admin.sk.modal-percakapan :sk="$sk" :return-to-detail="true" />
</div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sk.css') }}">
@endpush