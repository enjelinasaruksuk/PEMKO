<?php

namespace Tests\Feature;

use App\Models\Instansi;
use App\Models\Pengguna;
use App\Models\Perda;
use App\Models\Perwali;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiOwnershipAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_perda_and_perwali_mutations_are_limited_to_the_authenticated_instansi(): void
    {
        $instansiA = $this->createInstansi('Instansi A');
        $instansiB = $this->createInstansi('Instansi B');
        $userA = $this->createPengguna($instansiA, 'unit_layanan', 'user-a');
        $tokenA = $userA->createToken('test-token')->plainTextToken;

        $perdaA = Perda::create([
            'id_instansi' => $instansiA->id_instansi,
            'tentang' => 'Perda A',
        ]);
        $perdaB = Perda::create([
            'id_instansi' => $instansiB->id_instansi,
            'tentang' => 'Perda B',
        ]);
        $perwaliA = Perwali::create([
            'id_instansi' => $instansiA->id_instansi,
            'tentang' => 'Perwali A',
        ]);
        $perwaliB = Perwali::create([
            'id_instansi' => $instansiB->id_instansi,
            'tentang' => 'Perwali B',
        ]);

        $this->requestWithToken($tokenA)
            ->putJson("/api/unit-layanan/perda/{$perdaB->id}", ['tentang' => 'Perda B hacked'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Data Perda bukan milik instansi akun Anda.');

        $this->requestWithToken($tokenA)
            ->deleteJson("/api/unit-layanan/perda/{$perdaB->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'Data Perda bukan milik instansi akun Anda.');

        $this->requestWithToken($tokenA)
            ->putJson("/api/unit-layanan/perwali/{$perwaliB->id}", ['tentang' => 'Perwali B hacked'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Data Perwali bukan milik instansi akun Anda.');

        $this->requestWithToken($tokenA)
            ->deleteJson("/api/unit-layanan/perwali/{$perwaliB->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'Data Perwali bukan milik instansi akun Anda.');

        $this->assertDatabaseHas('perda', ['id' => $perdaB->id, 'tentang' => 'Perda B']);
        $this->assertDatabaseHas('perwali', ['id' => $perwaliB->id, 'tentang' => 'Perwali B']);

        $this->requestWithToken($tokenA)
            ->putJson("/api/unit-layanan/perda/{$perdaA->id}", ['tentang' => 'Perda A diperbarui'])
            ->assertOk()
            ->assertJsonPath('data.tentang', 'Perda A diperbarui');

        $this->requestWithToken($tokenA)
            ->deleteJson("/api/unit-layanan/perda/{$perdaA->id}")
            ->assertOk();

        $this->requestWithToken($tokenA)
            ->putJson("/api/unit-layanan/perwali/{$perwaliA->id}", ['tentang' => 'Perwali A diperbarui'])
            ->assertOk()
            ->assertJsonPath('data.tentang', 'Perwali A diperbarui');

        $this->requestWithToken($tokenA)
            ->deleteJson("/api/unit-layanan/perwali/{$perwaliA->id}")
            ->assertOk();

        $this->assertDatabaseMissing('perda', ['id' => $perdaA->id]);
        $this->assertDatabaseMissing('perwali', ['id' => $perwaliA->id]);
    }

    public function test_authenticated_unit_account_without_instansi_is_forbidden_from_api_data_endpoints(): void
    {
        $user = $this->createPengguna(null, 'unit_layanan', 'unit-without-instansi');
        $token = $user->createToken('test-token')->plainTextToken;

        $this->requestWithToken($token)
            ->getJson('/api/unit-layanan/profile')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun ini tidak terhubung dengan instansi.');

        $this->requestWithToken($token)
            ->postJson('/api/unit-layanan/perda', ['tentang' => 'Tidak boleh dibuat'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun ini tidak terhubung dengan instansi.');

        $this->requestWithToken($token)
            ->putJson('/api/unit-layanan/profile', ['nama_unit' => 'Tidak boleh disimpan'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun ini tidak terhubung dengan instansi.');
    }

    public function test_only_unit_layanan_role_can_access_unit_api_but_user_endpoint_accepts_all_roles(): void
    {
        $instansi = $this->createInstansi('Instansi Unit Test');
        $admin = $this->createPengguna(null, 'admin', 'api-admin');
        $instansiUser = $this->createPengguna($instansi, 'instansi', 'api-instansi');
        $unitUser = $this->createPengguna($instansi, 'unit_layanan', 'api-unit');
        $this->assertSame('unit_layanan', $unitUser->role?->nama_role);
        $adminToken = $admin->createToken('test-token')->plainTextToken;
        $instansiToken = $instansiUser->createToken('test-token')->plainTextToken;
        $unitToken = $unitUser->createToken('test-token')->plainTextToken;

        foreach ([$adminToken, $instansiToken] as $token) {
            $this->requestWithToken($token)
                ->getJson('/api/unit-layanan/profile')
                ->assertForbidden()
                ->assertJsonPath(
                    'message',
                    'Akun ini tidak memiliki role yang diizinkan untuk endpoint API tersebut.'
                );
        }

        $unitResponse = $this->requestWithToken($unitToken)->getJson('/api/unit-layanan/profile');
        $this->assertSame(200, $unitResponse->status(), $unitResponse->getContent());

        foreach ([$admin, $instansiUser, $unitUser] as $user) {
            $this->requestWithToken($user->createToken('user-endpoint')->plainTextToken)
                ->getJson('/api/user')
                ->assertOk()
                ->assertJsonPath('id_pengguna', $user->id_pengguna);
        }
    }

    private function createInstansi(string $name): Instansi
    {
        return Instansi::create([
            'nama_instansi' => $name,
            'level_instansi' => 1,
            'status' => 'aktif',
        ]);
    }

    private function requestWithToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function createPengguna(
        ?Instansi $instansi,
        string $roleName,
        string $username
    ): Pengguna {
        $role = Role::firstOrCreate(['nama_role' => $roleName]);

        return Pengguna::create([
            'id_role' => $role->id_role,
            'id_instansi' => $instansi?->id_instansi,
            'nama_pengguna' => $username,
            'email' => $username.'@example.test',
            'username' => $username,
            'password' => Hash::make('password-123'),
            'status' => 'aktif',
        ]);
    }
}
