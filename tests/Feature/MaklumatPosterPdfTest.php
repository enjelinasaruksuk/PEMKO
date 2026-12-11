<?php

namespace Tests\Feature;

use App\Models\Instansi;
use App\Models\Maklumat;
use App\Models\Pengguna;
use App\Models\ProfilUnitLayanan;
use App\Models\Role;
use App\Models\TandaTangan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
            'nama_penjabat' => 'Penjabat Test',
            'nip_penjabat' => '198001012005011001',
            'tanggal_input' => now(),
            'status' => 'disetujui',
        ]);
        ProfilUnitLayanan::create([
            'id_instansi' => $instansi->id_instansi,
            'nama_kepala' => 'Penjabat Test',
            'pangkat' => 'Kepala',
            'nip' => '19800101 200501 1 001',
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
}
