<?php

namespace Tests\Feature;

use App\Models\Instansi;
use App\Models\Maklumat;
use App\Models\Pengguna;
use App\Models\ProfilUnitLayanan;
use App\Models\Role;
use App\Models\TandaTangan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class MaklumatPosterPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_instansi_can_render_a_one_page_approved_maklumat_pdf(): void
    {
        $instansi = Instansi::create([
            'nama_instansi' => 'Instansi Test',
            'level_instansi' => 1,
            'status' => 'aktif',
        ]);
        $role = Role::firstOrCreate(['nama_role' => 'instansi']);
        $user = Pengguna::create([
            'id_role' => $role->id_role,
            'id_instansi' => $instansi->id_instansi,
            'nama_pengguna' => 'pemilik-maklumat',
            'email' => 'pemilik-maklumat@example.test',
            'username' => 'pemilik-maklumat',
            'password' => Hash::make('password-123'),
            'status' => 'aktif',
        ]);
        $maklumat = Maklumat::create([
            'id_instansi' => $instansi->id_instansi,
            'isi_maklumat' => Maklumat::ISI_STANDAR,
            'nama_penjabat' => 'Penjabat Record Test',
            'nip_penjabat' => '198001012005011001',
            'pangkat_penjabat' => 'Pangkat Record Test',
            'tanggal_input' => now(),
            'status' => 'disetujui',
        ]);
        ProfilUnitLayanan::create([
            'id_instansi' => $instansi->id_instansi,
            'nama_kepala' => 'Penjabat Profil Test',
            'pangkat' => 'Pangkat Profil Test',
            'nip' => '19700101 199001 1 001',
        ]);
        TandaTangan::create([
            'nip' => '198001012005011001',
            'path' => null,
            'gambar' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=',
        ]);

        $response = $this->actingAs($user)
            ->get(route('pdf.maklumat', $maklumat))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        preg_match_all('/\/Type\s*\/Page\b/', $response->getContent(), $pages);

        $this->assertCount(1, $pages[0]);

        preg_match('/\/MediaBox\s*\[\s*[-\d.]+\s+[-\d.]+\s+([\d.]+)\s+([\d.]+)\s*\]/', $response->getContent(), $mediaBox);

        $this->assertNotEmpty($mediaBox);
        $this->assertEqualsWithDelta(595, (float) $mediaBox[1], 2);
        $this->assertEqualsWithDelta(651, (float) $mediaBox[2], 2);
    }

    public function test_pdf_uses_record_signatory_instansi_and_fixed_approval_date(): void
    {
        $instansi = $this->createInstansi('Instansi Record');
        $user = $this->createPengguna($instansi, 'instansi', 'record-owner');
        $approvedAt = now()->subDays(17)->setTime(14, 25);
        $maklumat = $this->createMaklumat($instansi, [
            'nama_penjabat' => 'Nama dari Record',
            'nip_penjabat' => '198001012005011001',
            'pangkat_penjabat' => 'Pangkat dari Record',
            'disetujui_pada' => $approvedAt,
            'status' => 'disetujui',
        ]);
        ProfilUnitLayanan::create([
            'id_instansi' => $instansi->id_instansi,
            'nama_kepala' => 'Nama dari Profil',
            'pangkat' => 'Pangkat dari Profil',
            'nip' => '19700101 199001 1 001',
        ]);
        $this->createSignature('198001012005011001');

        $captured = [];
        $pdf = $this->mockPdf(2, $captured);

        $this->travelTo(now()->addDays(30));
        $this->actingAs($user)->get(route('pdf.maklumat', $maklumat))->assertOk();
        $this->actingAs($user)->get(route('pdf.maklumat', $maklumat))->assertOk();

        $expectedDate = 'Batam, ' . $approvedAt->translatedFormat('d F Y');
        foreach ($captured as $data) {
            $this->assertSame('Nama dari Record', $data['nama']);
            $this->assertSame('Pangkat dari Record', $data['pangkat']);
            $this->assertSame('198001012005011001', $data['nip']);
            $this->assertSame('Instansi Record', $data['instansi']);
            $this->assertSame($expectedDate, $data['tanggal']);
            $this->assertStringStartsWith('data:image/png;base64,', $data['ttd']);
            $this->assertArrayNotHasKey('isi', $data);
            $this->assertArrayNotHasKey('jabatan', $data);
        }

        $this->assertCount(2, $captured);
        $this->assertSame($captured[0]['tanggal'], $captured[1]['tanggal']);
        $pdf->shouldHaveReceived('stream')->twice();
    }

    public function test_legacy_record_uses_profile_signatory_and_logs_warning(): void
    {
        $instansi = $this->createInstansi('Instansi Legacy');
        $user = $this->createPengguna($instansi, 'instansi', 'legacy-owner');
        $maklumat = $this->createMaklumat($instansi, [
            'nama_penjabat' => null,
            'nip_penjabat' => null,
            'status' => 'disetujui',
        ]);
        ProfilUnitLayanan::create([
            'id_instansi' => $instansi->id_instansi,
            'nama_kepala' => 'Pejabat dari Profil',
            'pangkat' => 'Pangkat Profil',
            'nip' => '19700101 199001 1 001',
        ]);
        $this->createSignature('197001011990011001');
        Log::shouldReceive('warning')->once()->with(
            'Maklumat lama dicetak dengan data penjabat dari profil instansi.',
            ['maklumat_id' => $maklumat->id, 'id_instansi' => $instansi->id_instansi]
        );

        $captured = [];
        $this->mockPdf(1, $captured);

        $this->actingAs($user)->get(route('pdf.maklumat', $maklumat))->assertOk();

        $this->assertSame('Pejabat dari Profil', $captured[0]['nama']);
        $this->assertSame('Pangkat Profil', $captured[0]['pangkat']);
        $this->assertSame('197001011990011001', $captured[0]['nip']);
        $this->assertSame('Instansi Legacy', $captured[0]['instansi']);
    }

    public function test_profile_rank_is_used_only_when_profile_nip_matches_record(): void
    {
        $instansi = $this->createInstansi('Instansi Pangkat');
        $user = $this->createPengguna($instansi, 'instansi', 'rank-owner');
        ProfilUnitLayanan::create([
            'id_instansi' => $instansi->id_instansi,
            'nama_kepala' => 'Pejabat Profil',
            'pangkat' => 'Pangkat Profil',
            'nip' => '19700101 199001 1 001',
        ]);
        $matching = $this->createMaklumat($instansi, [
            'nama_penjabat' => 'Pejabat Record 1',
            'nip_penjabat' => '197001011990011001',
            'pangkat_penjabat' => null,
            'status' => 'disetujui',
        ]);
        $different = $this->createMaklumat($instansi, [
            'nama_penjabat' => 'Pejabat Record 2',
            'nip_penjabat' => '198001012005011001',
            'pangkat_penjabat' => null,
            'status' => 'disetujui',
        ]);
        $this->createSignature('197001011990011001');
        $this->createSignature('198001012005011001');

        $captured = [];
        $this->mockPdf(2, $captured);

        $this->actingAs($user)->get(route('pdf.maklumat', $matching))->assertOk();
        $this->actingAs($user)->get(route('pdf.maklumat', $different))->assertOk();

        $this->assertSame('Pangkat Profil', $captured[0]['pangkat']);
        $this->assertNull($captured[1]['pangkat']);
    }

    public function test_secretariat_level_one_pdf_hides_rank_and_nip_but_other_instansi_keep_them(): void
    {
        $secretariat = $this->createInstansi('Sekretariat Daerah Kota Batam');
        $secretariatUser = $this->createPengguna($secretariat, 'instansi', 'secretariat-pdf-owner');
        $child = $this->createInstansi('Unit Sekretariat Daerah', $secretariat);
        $childUser = $this->createPengguna($child, 'instansi', 'secretariat-child-owner');
        $regular = $this->createInstansi('Dinas Perhubungan');
        $regularUser = $this->createPengguna($regular, 'instansi', 'regular-pdf-owner');
        $maklumatSecretariat = $this->createMaklumat($secretariat, [
            'nama_penjabat' => 'Nama Sekretariat',
            'nip_penjabat' => '198001012005011001',
            'pangkat_penjabat' => 'Pangkat Sekretariat',
            'status' => 'disetujui',
        ]);
        $maklumatChild = $this->createMaklumat($child, [
            'nama_penjabat' => 'Nama Unit',
            'nip_penjabat' => '198001012005011001',
            'pangkat_penjabat' => 'Pangkat Unit',
            'status' => 'disetujui',
        ]);
        $maklumatRegular = $this->createMaklumat($regular, [
            'nama_penjabat' => 'Nama Dinas',
            'nip_penjabat' => '198001012005011001',
            'pangkat_penjabat' => 'Pangkat Dinas',
            'status' => 'disetujui',
        ]);
        $this->createSignature('198001012005011001');

        $captured = [];
        $this->mockPdf(3, $captured);

        $this->actingAs($secretariatUser)->get(route('pdf.maklumat', $maklumatSecretariat))->assertOk();
        $this->actingAs($childUser)->get(route('pdf.maklumat', $maklumatChild))->assertOk();
        $this->actingAs($regularUser)->get(route('pdf.maklumat', $maklumatRegular))->assertOk();

        $this->assertFalse($captured[0]['tampilkanDetailPenjabat']);
        $this->assertTrue($captured[1]['tampilkanDetailPenjabat']);
        $this->assertTrue($captured[2]['tampilkanDetailPenjabat']);

        $secretariatHtml = view('pdf.maklumat', $captured[0])->render();
        $this->assertStringContainsString('Nama Sekretariat', $secretariatHtml);
        $this->assertStringNotContainsString('Pangkat Sekretariat', $secretariatHtml);
        $this->assertStringNotContainsString('NIP. 198001012005011001', $secretariatHtml);

        foreach ([1 => 'Unit', 2 => 'Dinas'] as $index => $label) {
            $html = view('pdf.maklumat', $captured[$index])->render();
            $this->assertStringContainsString('Pangkat ' . $label, $html);
            $this->assertStringContainsString('NIP. 198001012005011001', $html);
        }
    }

    public function test_pdf_access_matrix_and_unapproved_statuses_are_unchanged(): void
    {
        $parent = $this->createInstansi('Instansi Induk');
        $child = $this->createInstansi('Unit Layanan', $parent);
        $other = $this->createInstansi('Instansi Lain');
        $owner = $this->createPengguna($parent, 'instansi', 'maklumat-owner');
        $unit = $this->createPengguna($child, 'unit_layanan', 'maklumat-unit');
        $admin = $this->createPengguna(null, 'admin', 'maklumat-admin');
        $otherUser = $this->createPengguna($other, 'instansi', 'other-owner');
        $maklumat = $this->createMaklumat($parent, [
            'nama_penjabat' => 'Pejabat Record',
            'nip_penjabat' => '198001012005011001',
            'pangkat_penjabat' => 'Pangkat Record',
            'status' => 'disetujui',
        ]);
        $this->createSignature('198001012005011001');

        $captured = [];
        $this->mockPdf(3, $captured);

        $this->actingAs($owner)->get(route('pdf.maklumat', $maklumat))->assertOk();
        $this->actingAs($unit)->get(route('pdf.maklumat', $maklumat))->assertOk();
        $this->actingAs($admin)->get(route('pdf.maklumat', $maklumat))->assertOk();
        $this->actingAs($otherUser)->get(route('pdf.maklumat', $maklumat))->assertForbidden();

        foreach (['pending', 'ditolak'] as $status) {
            $maklumat->update(['status' => $status]);
            $this->actingAs($owner)->get(route('pdf.maklumat', $maklumat))->assertForbidden();
        }
    }

    public function test_admin_approval_sets_date_and_rejects_missing_signatory_details(): void
    {
        $instansi = $this->createInstansi('Instansi Pengajuan');
        $admin = $this->createPengguna(null, 'admin', 'maklumat-approver');
        $maklumat = $this->createMaklumat($instansi, [
            'nama_penjabat' => 'Pejabat Disetujui',
            'nip_penjabat' => '198001012005011001',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.maklumat.update', $maklumat), ['keputusan' => 'disetujui'])
            ->assertRedirect(route('admin.maklumat.index'));

        $this->assertNotNull($maklumat->fresh()->disetujui_pada);

        foreach ([
            ['nama_penjabat' => null, 'nip_penjabat' => '198001012005011001'],
            ['nama_penjabat' => 'Pejabat tanpa NIP', 'nip_penjabat' => null],
        ] as $missingDetails) {
            $invalid = $this->createMaklumat($instansi, $missingDetails + ['status' => 'pending']);

            $this->actingAs($admin)
                ->put(route('admin.maklumat.update', $invalid), ['keputusan' => 'disetujui'])
                ->assertStatus(422)
                ->assertSeeText('Persetujuan ditolak: nama penjabat dan NIP harus diisi.');

            $this->assertSame('pending', $invalid->fresh()->status);
            $this->assertNull($invalid->fresh()->disetujui_pada);
        }
    }

    public function test_instansi_submission_saves_rank_and_prefills_it_from_profile(): void
    {
        $instansi = $this->createInstansi('Instansi Pengaju');
        $user = $this->createPengguna($instansi, 'instansi', 'rank-submitter');
        $profile = ProfilUnitLayanan::create([
            'id_instansi' => $instansi->id_instansi,
            'nama_kepala' => 'Pejabat Lama',
            'pangkat' => 'Pangkat Profil Prefill',
            'nip' => '19700101 199001 1 001',
        ]);
        $pending = $this->createMaklumat($instansi, ['status' => 'pending']);
        $this->createSignature('198001012005011001');

        $this->actingAs($user)
            ->get(route('instansi.maklumat.index'))
            ->assertOk()
            ->assertSee('value="Pangkat Profil Prefill"', false);

        $this->actingAs($user)
            ->post(route('instansi.maklumat.store'), [
                'nama_penjabat_baru' => 'Pejabat Baru',
                'nip_penjabat_baru' => '198001012005011001',
                'pangkat_penjabat_baru' => 'Pangkat Baru',
            ])
            ->assertRedirect(route('instansi.maklumat.index'));

        $this->assertSame('Pangkat Baru', $pending->fresh()->pangkat_penjabat);
        $this->assertSame('Pangkat Profil Prefill', $profile->pangkat);
    }

    private function createInstansi(string $name, ?Instansi $parent = null): Instansi
    {
        return Instansi::create([
            'id_instansi_induk' => $parent?->id_instansi,
            'nama_instansi' => $name,
            'level_instansi' => $parent ? 2 : 1,
            'status' => 'aktif',
        ]);
    }

    private function createPengguna(?Instansi $instansi, string $roleName, string $username): Pengguna
    {
        $role = Role::firstOrCreate(['nama_role' => $roleName]);

        return Pengguna::create([
            'id_role' => $role->id_role,
            'id_instansi' => $instansi?->id_instansi,
            'nama_pengguna' => $username,
            'email' => $username . '@example.test',
            'username' => $username,
            'password' => Hash::make('password-123'),
            'status' => 'aktif',
        ]);
    }

    private function createMaklumat(Instansi $instansi, array $attributes = []): Maklumat
    {
        return Maklumat::create($attributes + [
            'id_instansi' => $instansi->id_instansi,
            'isi_maklumat' => Maklumat::ISI_STANDAR,
            'tanggal_input' => now(),
            'status' => 'pending',
        ]);
    }

    private function createSignature(string $nip): void
    {
        TandaTangan::create([
            'nip' => $nip,
            'path' => null,
            'gambar' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=',
        ]);
    }

    private function mockPdf(int $times, array &$captured): \Mockery\MockInterface
    {
        $pdf = \Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        $pdf->shouldReceive('setPaper')->times($times)->with('a4')->andReturnSelf();
        $pdf->shouldReceive('stream')->times($times)->andReturn(response('mock pdf'));

        Pdf::shouldReceive('loadView')
            ->times($times)
            ->with('pdf.maklumat', \Mockery::on(function (array $data) use (&$captured): bool {
                $captured[] = $data;

                return true;
            }))
            ->andReturn($pdf);

        return $pdf;
    }
}
