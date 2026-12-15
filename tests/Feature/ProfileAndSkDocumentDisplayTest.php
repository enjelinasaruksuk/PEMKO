<?php

namespace Tests\Feature;

use App\Models\Instansi;
use App\Models\Pelayanan;
use App\Models\Pengguna;
use App\Models\ProfilUnitLayanan;
use App\Models\Role;
use App\Models\Sk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileAndSkDocumentDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_pages_show_saved_job_title_and_job_status_for_both_levels(): void
    {
        $instansi = $this->createInstansi('Sekretariat Daerah', 1);
        $instansiUser = $this->createPengguna($instansi, 'instansi', 'profile-level-one');
        $unit = $this->createInstansi('Bagian Layanan Uji', 2, $instansi->id_instansi);
        $unitUser = $this->createPengguna($unit, 'unit_layanan', 'profile-level-two');

        $this->actingAs($instansiUser)
            ->put(route('instansi.profile.update'), [
                'nama_jabatan' => 'Sekretaris Daerah',
                'jabatan' => 'PLT',
            ])
            ->assertRedirect(route('instansi.profile'));

        $this->assertDatabaseHas('profil_unit_layanan', [
            'id_instansi' => $instansi->id_instansi,
            'nama_jabatan' => 'Sekretaris Daerah',
            'jabatan' => 'PLT',
        ]);

        $this->get(route('instansi.profile'))
            ->assertOk()
            ->assertSee('NAMA JABATAN')
            ->assertSee('Sekretaris Daerah')
            ->assertSee('Jabatan')
            ->assertSee('PLT');

        $this->actingAs($unitUser)
            ->put(route('unit_layanan.profile.update'), [
                'nama_jabatan' => 'Kepala Bagian Layanan',
                'jabatan' => 'Non PLT',
            ])
            ->assertRedirect(route('unit_layanan.profile'));

        $this->assertDatabaseHas('profil_unit_layanan', [
            'id_instansi' => $unit->id_instansi,
            'nama_jabatan' => 'Kepala Bagian Layanan',
            'jabatan' => 'Non PLT',
        ]);

        $this->get(route('unit_layanan.profile'))
            ->assertOk()
            ->assertSee('NAMA JABATAN')
            ->assertSee('Kepala Bagian Layanan')
            ->assertSee('Jabatan')
            ->assertSee('Non PLT');
    }

    public function test_level_one_sk_heading_uses_job_title_from_its_own_profile(): void
    {
        $owner = $this->createInstansi('Sekretariat Daerah', 1);
        $profile = $this->createProfile($owner, 'Sekretaris Daerah');

        $markup = $this->renderSkMarkup($owner, $profile);
        $text = $this->plainText($markup);
        $headingLines = $this->documentHeadingLines($markup);

        $this->assertSame('KEPUTUSAN SEKRETARIS DAERAH KOTA BATAM', $headingLines[0]);
        $this->assertSame('SEKRETARIS DAERAH KOTA BATAM', $headingLines[8]);
        $this->assertStringContainsString('perlu menetapkan Keputusan Sekretariat Daerah tentang', $text);
        $this->assertStringContainsString('Keputusan Sekretariat Daerah Kota Batam Nomor SK-LAMA dicabut', $text);
        $this->assertStringContainsString('LAMPIRAN : KEPUTUSAN SEKRETARIAT DAERAH', $text);
    }

    public function test_level_two_sk_heading_uses_job_title_from_the_unit_profile_not_parent_name(): void
    {
        $parent = $this->createInstansi('Sekretariat Daerah', 1);
        $unit = $this->createInstansi('Unit Pelayanan Contoh', 2, $parent->id_instansi);
        $profile = $this->createProfile($unit, 'Camat Batu Ampar');

        $markup = $this->renderSkMarkup($unit, $profile);
        $text = $this->plainText($markup);
        $headingLines = $this->documentHeadingLines($markup);

        $this->assertSame('KEPUTUSAN CAMAT BATU AMPAR KOTA BATAM', $headingLines[0]);
        $this->assertSame('CAMAT BATU AMPAR KOTA BATAM', $headingLines[8]);
        $this->assertStringNotContainsString('SEKRETARIAT DAERAH', $headingLines[0]);
        $this->assertStringNotContainsString('SEKRETARIAT DAERAH', $headingLines[8]);
        $this->assertSame('STANDAR PELAYANAN UNIT PELAYANAN CONTOH', $headingLines[5]);
        $this->assertStringContainsString('perlu menetapkan Keputusan Unit Pelayanan Contoh tentang', $text);
        $this->assertStringContainsString('Keputusan Unit Pelayanan Contoh Kota Batam Nomor SK-LAMA dicabut', $text);
        $this->assertStringContainsString('LAMPIRAN : KEPUTUSAN UNIT PELAYANAN CONTOH', $text);
    }

    public function test_level_two_sk_heading_falls_back_to_parent_name_when_job_title_is_empty(): void
    {
        $parent = $this->createInstansi('Sekretariat Daerah', 1);
        $unit = $this->createInstansi('Unit Pelayanan Contoh', 2, $parent->id_instansi);

        foreach ([null, '', '   '] as $kosong) {
            $profile = ProfilUnitLayanan::updateOrCreate(
                ['id_instansi' => $unit->id_instansi],
                ['nama_unit' => $unit->nama_instansi, 'nama_jabatan' => $kosong, 'jabatan' => 'Non PLT']
            );

            $headingLines = $this->documentHeadingLines($this->renderSkMarkup($unit, $profile));

            $this->assertSame('KEPUTUSAN SEKRETARIAT DAERAH KOTA BATAM', $headingLines[0]);
            $this->assertSame('SEKRETARIAT DAERAH KOTA BATAM', $headingLines[8]);
        }
    }

    public function test_level_two_sk_without_parent_and_without_job_title_falls_back_to_its_own_name(): void
    {
        $unitWithoutParent = $this->createInstansi('Unit Tanpa Induk', 2);
        $profile = $this->createProfile($unitWithoutParent, null);

        $headingLines = $this->documentHeadingLines($this->renderSkMarkup($unitWithoutParent, $profile));

        $this->assertSame('KEPUTUSAN UNIT TANPA INDUK KOTA BATAM', $headingLines[0]);
        $this->assertSame('UNIT TANPA INDUK KOTA BATAM', $headingLines[8]);
    }

    public function test_empty_sk_owner_name_uses_safe_fallback_in_the_three_updated_sections(): void
    {
        $owner = $this->createInstansi('Instansi Uji', 1);
        $profile = $this->createProfile($owner, 'Kepala Instansi Uji');
        $text = $this->plainText($this->renderSkMarkup($owner, $profile, ''));

        $this->assertStringContainsString('perlu menetapkan Keputusan Instansi tentang', $text);
        $this->assertStringContainsString('Keputusan Instansi Kota Batam Nomor SK-LAMA dicabut', $text);
        $this->assertStringContainsString('LAMPIRAN : KEPUTUSAN INSTANSI', $text);
    }

    public function test_headings_use_multibyte_uppercase(): void
    {
        $owner = $this->createInstansi('Bagian Organisasi ñ-2', 2);
        $profile = $this->createProfile($owner, 'Kepala Bagian ñ');
        $markup = $this->renderSkMarkup($owner, $profile);
        $text = $this->plainText($markup);
        $headingLines = $this->documentHeadingLines($markup);

        $this->assertSame('KEPUTUSAN KEPALA BAGIAN Ñ KOTA BATAM', $headingLines[0]);
        $this->assertStringContainsString('LAMPIRAN : KEPUTUSAN BAGIAN ORGANISASI Ñ-2', $text);
        $this->assertStringContainsString('Keputusan Bagian Organisasi ñ-2 tentang', $text);
    }

    public function test_replacement_sk_has_no_perubahan_prefix_or_ordinal_in_titles(): void
    {
        $owner = $this->createInstansi('Kecamatan Batu Ampar', 2);
        $profile = $this->createProfile($owner, 'Camat Batu Ampar');

        // jenis_sk = "Menggantikan SK Sebelumnya", nomor_perubahan = 1
        $markup = $this->renderSkMarkup($owner, $profile);
        $text = $this->plainText($markup);
        $headingLines = $this->documentHeadingLines($markup);

        $this->assertSame('STANDAR PELAYANAN KECAMATAN BATU AMPAR', $headingLines[5]);
        $this->assertSame('KOTA BATAM', $headingLines[6]);

        $this->assertStringNotContainsString('PERUBAHAN', $text);
        $this->assertStringNotContainsString('PERTAMA', $text);
        $this->assertStringNotContainsString('KEDUA STANDAR', $text);
    }

    public function test_attachment_header_is_aligned_in_one_table_with_full_title(): void
    {
        $owner = $this->createInstansi('Kecamatan Batu Ampar', 2);
        $profile = $this->createProfile($owner, 'Camat Batu Ampar');

        $markup = $this->renderSkMarkup($owner, $profile);
        $text = $this->plainText($markup);

        $this->assertStringContainsString('LAMPIRAN : KEPUTUSAN KECAMATAN BATU AMPAR', $text);
        $this->assertStringContainsString('NOMOR : SK-TEST', $text);
        $this->assertStringContainsString(
            'TENTANG : STANDAR PELAYANAN (SP) LAYANAN UJI KOTA BATAM TAHUN 2026',
            $text
        );
        // Judul tengah lampiran tetap dua baris; kepala lampiran satu baris.
        $this->assertSame(1, substr_count($markup, 'STANDAR PELAYANAN (SP)<br>LAYANAN UJI'));
    }

    public function test_signature_block_uses_saved_job_title_snapshot(): void
    {
        $owner = $this->createInstansi('Kecamatan Batu Ampar', 2);
        $profile = $this->createProfile($owner, 'Camat Batu Ampar');

        $text = $this->plainText($this->renderSkMarkup($owner, $profile));

        $this->assertStringContainsString('NAMA JABATAN TANDA TANGAN,', $text);
        $this->assertStringContainsString('Nama Penanda Tangan', $text);
        $this->assertStringContainsString('PANGKAT TANDA TANGAN', $text);
        $this->assertStringContainsString('NIP. 1234567890', $text);
    }

    public function test_signature_block_falls_back_to_level_one_name_for_drafts_without_snapshot(): void
    {
        $parent = $this->createInstansi('Sekretariat Daerah', 1);
        $unit = $this->createInstansi('Unit Pelayanan Contoh', 2, $parent->id_instansi);
        $profile = $this->createProfile($unit, 'Camat Contoh');

        $text = $this->plainText(
            $this->renderSkMarkup($unit, $profile, null, ['ttd_jabatan' => null])
        );

        $this->assertStringContainsString('SEKRETARIAT DAERAH,', $text);
        $this->assertStringNotContainsString('NAMA JABATAN TANDA TANGAN', $text);
    }

    public function test_mengingat_list_has_updated_items_and_numbering(): void
    {
        $owner = $this->createInstansi('Sekretariat Daerah', 1);
        $profile = $this->createProfile($owner, 'Sekretaris Daerah');

        $markup = $this->renderSkMarkup($owner, $profile);

        $this->assertStringNotContainsString('Peraturan Pemerintah Nomor 17 Tahun 2018', $markup);
        $this->assertMatchesRegularExpression(
            '/<td>5\.<\/td>\s*<td class="j">Peraturan Menteri Aparatur Sipil Negara/',
            $markup
        );
        $this->assertMatchesRegularExpression(
            '/<td>6\.<\/td>\s*<td class="j">Peraturan Menteri Dalam Negeri Nomor 80 Tahun 2015/',
            $markup
        );
        $this->assertMatchesRegularExpression(
            '/<td>7\.<\/td>\s*<td class="j">Peraturan Daerah Kota Batam Nomor 1 Tahun 2014 tentang Penyelenggaraan Pelayanan Publik/',
            $markup
        );
    }

    private function renderSkMarkup(
        Instansi $owner,
        ProfilUnitLayanan $profile,
        ?string $namaUnitOverride = null,
        array $skOverrides = []
    ): string {
        $namaInstansiLevel1 = $owner->induk?->nama_instansi ?: $owner->nama_instansi;
        $layanan = Pelayanan::create([
            'id_instansi' => $owner->id_instansi,
            'nama_layanan' => 'Layanan Uji',
        ]);
        $sk = new Sk(array_merge([
            'id_instansi' => $owner->id_instansi,
            'no_sk' => 'SK-TEST',
            'tanggal_sk' => '2026-01-01',
            'jenis_sk' => 'Menggantikan SK Sebelumnya',
            'no_sk_sebelumnya' => 'SK-LAMA',
            'nomor_perubahan' => 1,
            'ttd_nama' => 'Nama Penanda Tangan',
            'ttd_nip' => '1234567890',
            'ttd_pangkat' => 'PANGKAT TANDA TANGAN',
            'ttd_jabatan' => 'NAMA JABATAN TANDA TANGAN',
        ], $skOverrides));
        $sk->id = 1;
        $sk->setRelation('instansi', $owner);

        return view('pdf.sk', [
            'sk' => $sk,
            'namaUnit' => $namaUnitOverride ?? $owner->nama_instansi,
            'kop' => $profile->load('instansi.induk'),
            'logoSk' => null,
            'ttd' => null,
            'layananList' => collect([$layanan]),
            'perdaList' => collect(),
            'namaInstansiLevel1' => $namaInstansiLevel1,
            'perwaliList' => collect(),
        ])->render();
    }

    /**
     * Teks polos tanpa tag HTML dan dengan spasi dirapikan,
     * supaya tidak bergantung pada struktur tabel.
     */
    private function plainText(string $markup): string
    {
        return trim(preg_replace('/\s+/', ' ', strip_tags($markup)) ?? '');
    }

    private function documentHeadingLines(string $markup): array
    {
        preg_match('/<div class="c">(.*?)<\\/div>/s', $markup, $matches);

        return array_map(
            fn (string $line): string => trim(preg_replace('/\\s+/', ' ', strip_tags($line)) ?? ''),
            preg_split('/<br\\s*\\/?>/i', $matches[1] ?? '') ?: []
        );
    }

    private function createProfile(Instansi $instansi, ?string $namaJabatan): ProfilUnitLayanan
    {
        return ProfilUnitLayanan::create([
            'id_instansi' => $instansi->id_instansi,
            'nama_unit' => $instansi->nama_instansi,
            'nama_jabatan' => $namaJabatan,
            'jabatan' => 'PLT',
        ]);
    }

    private function createInstansi(string $name, int $level, ?int $parentId = null): Instansi
    {
        return Instansi::create([
            'nama_instansi' => $name,
            'level_instansi' => $level,
            'id_instansi_induk' => $parentId,
            'status' => 'aktif',
        ]);
    }

    private function createPengguna(Instansi $instansi, string $roleName, string $username): Pengguna
    {
        $role = Role::firstOrCreate(['nama_role' => $roleName]);

        return Pengguna::create([
            'id_role' => $role->id_role,
            'id_instansi' => $instansi->id_instansi,
            'nama_pengguna' => $username,
            'email' => $username.'@example.test',
            'username' => $username,
            'password' => Hash::make('password-123'),
            'status' => 'aktif',
        ]);
    }

        public function test_sekda_signature_shows_only_name_without_rank_and_nip(): void
    {
        $sekda = $this->createInstansi('Sekretariat Daerah', 1);
        $unit = $this->createInstansi('Bagian Organisasi', 2, $sekda->id_instansi);
        $profile = $this->createProfile($unit, 'Kepala Bagian Organisasi');

        $text = $this->plainText($this->renderSkMarkup($unit, $profile));

        $this->assertStringContainsString('Nama Penanda Tangan', $text);
        $this->assertStringContainsString('NAMA JABATAN TANDA TANGAN,', $text);
        $this->assertStringNotContainsString('PANGKAT TANDA TANGAN', $text);
        $this->assertStringNotContainsString('NIP. 1234567890', $text);
    }

    public function test_non_sekda_signature_still_shows_rank_and_nip(): void
    {
        $camat = $this->createInstansi('Kecamatan Batu Ampar', 1);
        $profile = $this->createProfile($camat, 'Camat Batu Ampar');

        $text = $this->plainText($this->renderSkMarkup($camat, $profile));

        $this->assertStringContainsString('Nama Penanda Tangan', $text);
        $this->assertStringContainsString('PANGKAT TANDA TANGAN', $text);
        $this->assertStringContainsString('NIP. 1234567890', $text);
    }
}