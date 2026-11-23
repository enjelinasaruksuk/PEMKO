<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sk extends Model
{
    protected $table = 'sk';

    protected $fillable = [
        'id_instansi',
        'no_sk',
        'tanggal_sk',
        'jenis_sk',
        'nomor_perubahan',
        'no_sk_sebelumnya',
        'status',
        'pengesahan',
        'konfirmasi',
        'catatan_konfirmasi',
        'review_status',
        'review_comment',
        'submitted_at',
        'admin_reviewed_at',
        'ttd_nama',
        'ttd_nip',
        'ttd_pangkat',
        'ttd_jabatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sk' => 'date',
            'submitted_at' => 'datetime',
            'admin_reviewed_at' => 'datetime',
        ];
    }

    public const REVIEW_DRAFT = 'draft';

    public const REVIEW_PENDING_ADMIN = 'menunggu_admin';

    public const REVIEW_NEEDS_CHANGES = 'perlu_perbaikan';

    public const REVIEW_PENDING_INSTANSI = 'menunggu_instansi';

    public const REVIEW_APPROVED = 'disetujui';

    public function isEditableByOwner(): bool
    {
        return in_array($this->review_status, [
            self::REVIEW_DRAFT,
            self::REVIEW_NEEDS_CHANGES,
        ], true);
    }

    public function getNomorPerubahanAttribute(mixed $value): int
    {
        if ((int) $value > 0) {
            return (int) $value;
        }

        return $this->nomorPerubahanDalamRantai();
    }

    public function getLabelPerubahanAttribute(): ?string
    {
        $nomorPerubahan = $this->nomor_perubahan;
        if ($nomorPerubahan === 0) {
            return null;
        }

        return match ($nomorPerubahan) {
            1 => 'PERTAMA',
            2 => 'KEDUA',
            3 => 'KETIGA',
            4 => 'KEEMPAT',
            5 => 'KELIMA',
            6 => 'KEENAM',
            7 => 'KETUJUH',
            8 => 'KEDELAPAN',
            9 => 'KESEMBILAN',
            10 => 'KESEPULUH',
            default => 'KE-'.$nomorPerubahan,
        };
    }

    private function nomorPerubahanDalamRantai(array $visited = []): int
    {
        $id = $this->getKey();
        if ($id && in_array((int) $id, $visited, true)) {
            return 0;
        }

        if ($id) {
            $visited[] = (int) $id;
        }

        if ($this->jenis_sk !== 'Menggantikan SK Sebelumnya' || blank($this->no_sk_sebelumnya)) {
            return 0;
        }

        $skSebelumnya = self::query()
            ->where('id_instansi', $this->id_instansi)
            ->where('no_sk', $this->no_sk_sebelumnya)
            ->when($id, fn ($query) => $query->where($this->getKeyName(), '!=', $id))
            ->latest('id')
            ->first();

        if (! $skSebelumnya) {
            return 1;
        }

        $nomorTersimpan = (int) $skSebelumnya->getRawOriginal('nomor_perubahan');
        $nomorSebelumnya = $nomorTersimpan > 0
            ? $nomorTersimpan
            : $skSebelumnya->nomorPerubahanDalamRantai($visited);

        return $nomorSebelumnya + 1;
    }

    public static function nomorPerubahanBerdasarkanSebelumnya(int $idInstansi, array $data): int
    {
        if (
            ($data['jenis_sk'] ?? null) !== 'Menggantikan SK Sebelumnya'
            || blank($data['no_sk_sebelumnya'] ?? null)
        ) {
            return 0;
        }

        $skSebelumnya = self::query()
            ->where('id_instansi', $idInstansi)
            ->where('no_sk', $data['no_sk_sebelumnya'])
            ->latest('id')
            ->first();

        return ($skSebelumnya?->nomor_perubahan ?? 0) + 1;
    }

    public function instansi()
    {
        return $this->belongsTo(Instansi::class, 'id_instansi', 'id_instansi');
    }

    public function pelayanan()
    {
        return $this->belongsToMany(Pelayanan::class, 'pelayanan_sk', 'sk_id', 'pelayanan_id')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SkMessage::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Nama dinas ditampilkan berdasarkan instansi pemilik SK,
     * supaya view lama (yang mengakses $sk->nama_dinas) tetap jalan
     * tanpa perlu menyimpan nama dinas secara redundan.
     */
    public function getNamaDinasAttribute(): ?string
    {
        return $this->instansi?->nama_instansi;
    }

    public function scopeMilikInstansi(Builder $query, int $idInstansi): Builder
    {
        return $query->where('id_instansi', $idInstansi);
    }
}
