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

    public function test_level_one_sk_heading_uses_its_instansi_name_not_job_title(): void
    {
        $owner = $this->createInstansi('Sekretariat Daerah', 1);
        $profile = $this->createProfile($owner, 'aaabbcddd');

        $markup = $this->renderSkMarkup($owner, $profile);
        $headingLines = $this->documentHeadingLines($markup);

        $this->assertSame('KEPUTUSAN SEKRETARIAT DAERAH KOTA BATAM', $headingLines[0]);
        $this->assertSame('SEKRETARIAT DAERAH KOTA BATAM', $headingLines[8]);
        $this->assertStringNotContainsString('AAABBCDDD', $headingLines[0]);
        $this->assertStringNotContainsString('AAABBCDDD', $headingLines[8]);
        $this->assertStringContainsString('perlu menetapkan Keputusan Sekretariat Daerah tentang', $markup);
        $this->assertStringContainsString('Keputusan Sekretariat Daerah Kota Batam Nomor SK-LAMA dicabut', $markup);
        $this->assertStringContainsString('LAMPIRAN : KEPUTUSAN SEKRETARIAT DAERAH', $markup);
        $this->assertStringNotContainsString('aaabbcddd', strtolower($markup));
        $this->assertStringContainsString('PANGKAT TANDA TANGAN', $markup);
        $this->assertStringNotContainsString('NAMA JABATAN TANDA TANGAN', $markup);
    }

    public function test_level_two_sk_heading_uses_parent_name_not_unit_or_job_title(): void
    {
        $parent = $this->createInstansi('Sekretariat Daerah', 1);
        $unit = $this->createInstansi('Unit Pelayanan Contoh', 2, $parent->id_instansi);
        $profile = $this->createProfile($unit, 'aaabbcddd');

        $markup = $this->renderSkMarkup($unit, $profile);
        $headingLines = $this->documentHeadingLines($markup);

        $this->assertSame('KEPUTUSAN SEKRETARIAT DAERAH KOTA BATAM', $headingLines[0]);
        $this->assertSame('SEKRETARIAT DAERAH KOTA BATAM', $headingLines[8]);
        $this->assertStringNotContainsString('UNIT PELAYANAN CONTOH', $headingLines[0]);
        $this->assertStringNotContainsString('AAABBCDDD', $headingLines[0]);
        $this->assertStringContainsString('STANDAR PELAYANAN UNIT PELAYANAN CONTOH', $headingLines[5]);
        $this->assertStringContainsString('perlu menetapkan Keputusan Unit Pelayanan Contoh tentang', $markup);
        $this->assertStringContainsString('Keputusan Unit Pelayanan Contoh Kota Batam Nomor SK-LAMA dicabut', $markup);
        $this->assertStringContainsString('LAMPIRAN : KEPUTUSAN UNIT PELAYANAN CONTOH', $markup);
        $this->assertSame(2, substr_count($markup, 'STANDAR PELAYANAN (SP)<br>LAYANAN UJI'));
        $this->assertStringNotContainsString('aaabbcddd', strtolower($markup));
    }

    public function test_level_two_sk_without_parent_falls_back_to_its_own_name(): void
    {
        $unitWithoutParent = $this->createInstansi('Unit Tanpa Induk', 2);
        $profile = $this->createProfile($unitWithoutParent, 'aaabbcddd');

        $headingLines = $this->documentHeadingLines($this->renderSkMarkup($unitWithoutParent, $profile));

        $this->assertSame('KEPUTUSAN UNIT TANPA INDUK KOTA BATAM', $headingLines[0]);
        $this->assertStringNotContainsString('AAABBCDDD', $headingLines[0]);
    }

    public function test_empty_sk_owner_name_uses_safe_fallback_in_the_three_updated_sections(): void
    {
        $owner = $this->createInstansi('Instansi Uji', 1);
        $profile = $this->createProfile($owner, 'aaabbcddd');
        $markup = $this->renderSkMarkup($owner, $profile, '');

        $this->assertStringContainsString('perlu menetapkan Keputusan Instansi tentang', $markup);
        $this->assertStringContainsString('Keputusan Instansi Kota Batam Nomor SK-LAMA dicabut', $markup);
        $this->assertStringContainsString('LAMPIRAN : KEPUTUSAN INSTANSI', $markup);
        $this->assertStringNotContainsString('aaabbcddd', strtolower($markup));
    }

    public function test_attachment_heading_uses_multibyte_uppercase_for_owner_name(): void
    {
        $owner = $this->createInstansi('Bagian Organisasi ñ-2', 2);
        $profile = $this->createProfile($owner, 'aaabbcddd');
        $markup = $this->renderSkMarkup($owner, $profile);

        $this->assertStringContainsString('LAMPIRAN : KEPUTUSAN BAGIAN ORGANISASI Ñ-2', $markup);
        $this->assertStringContainsString('Keputusan Bagian Organisasi ñ-2 tentang', $markup);
    }

    private function renderSkMarkup(
        Instansi $owner,
        ProfilUnitLayanan $profile,
        ?string $namaUnitOverride = null
    ): string {
        $namaInstansiLevel1 = $owner->induk?->nama_instansi ?: $owner->nama_instansi;
        $layanan = Pelayanan::create([
            'id_instansi' => $owner->id_instansi,
            'nama_layanan' => 'Layanan Uji',
        ]);
        $sk = new Sk([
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
        ]);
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

    private function documentHeadingLines(string $markup): array
    {
        preg_match('/<div class="c">(.*?)<\\/div>/s', $markup, $matches);

        return array_map(
            fn (string $line): string => trim(preg_replace('/\\s+/', ' ', strip_tags($line)) ?? ''),
            preg_split('/<br\\s*\\/?>/i', $matches[1] ?? '') ?: []
        );
    }

    private function createProfile(Instansi $instansi, string $namaJabatan): ProfilUnitLayanan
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
}
