<?php

namespace Tests\Feature;

use App\Mail\PasswordDiaturUlangMail;
use App\Models\Instansi;
use App\Models\Pengguna;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InactiveAccountAccessTest extends TestCase
{
    use RefreshDatabase;

    private const INACTIVE_MESSAGE = 'Akun Anda telah dinonaktifkan. Silakan hubungi admin.';

    public function test_disabling_an_account_revokes_all_tokens_and_old_token_is_rejected(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'admin-user');
        $target = $this->createPengguna($this->createInstansi(), 'unit_layanan', 'target-user');
        $token = $target->createToken('test-token')->plainTextToken;
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $target->id_pengguna]);

        $this->actingAs($admin)
            ->put(route('admin.pengguna.toggle_status', $target->id_pengguna))
            ->assertRedirect(route('admin.pengguna.index'));

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $target->id_pengguna]);
        $this->requestWithToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_password_reset_revokes_all_tokens(): void
    {
        Mail::fake();
        $admin = $this->createPengguna(null, 'admin', 'admin-user');
        $target = $this->createPengguna($this->createInstansi(), 'unit_layanan', 'reset-user');
        $token = $target->createToken('test-token')->plainTextToken;

        $this->actingAs($admin)
            ->post(route('admin.pengguna.reset_password', $target->id_pengguna))
            ->assertRedirect(route('admin.pengguna.index'));

        Mail::assertSent(PasswordDiaturUlangMail::class);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $target->id_pengguna]);
        $this->requestWithToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_deleting_an_account_removes_its_tokens(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'admin-user');
        $instansi = $this->createInstansi();
        $target = $this->createPengguna($instansi, 'unit_layanan', 'deleted-user');
        $this->createPengguna($instansi, 'instansi', 'remaining-user');
        $token = $target->createToken('test-token')->plainTextToken;

        $this->actingAs($admin)
            ->delete(route('admin.pengguna.destroy', $target->id_pengguna))
            ->assertRedirect(route('admin.pengguna.index'));

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $target->id_pengguna]);
        $this->requestWithToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_inactive_api_account_is_forbidden_and_logout_still_revokes_its_token(): void
    {
        $target = $this->createPengguna($this->createInstansi(), 'unit_layanan', 'inactive-api-user', 'nonaktif');
        $token = $target->createToken('test-token')->plainTextToken;

        $this->requestWithToken($token)
            ->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('message', self::INACTIVE_MESSAGE)
            ->assertJsonPath('errors.account.0', self::INACTIVE_MESSAGE);

        $logoutToken = $target->createToken('logout-token')->plainTextToken;
        $this->requestWithToken($logoutToken)
            ->postJson('/api/logout')
            ->assertForbidden()
            ->assertJsonPath('message', self::INACTIVE_MESSAGE);

        $this->assertDatabaseMissing('personal_access_tokens', ['name' => 'logout-token']);
    }

    public function test_inactive_web_session_is_logged_out_and_login_page_remains_available(): void
    {
        $user = $this->createPengguna($this->createInstansi(), 'unit_layanan', 'web-session-user');

        $this->post(route('login.submit'), [
            'username' => $user->username,
            'password' => 'correct-password',
        ])->assertRedirect(route('unit_layanan.profile'));

        Pengguna::whereKey($user->id_pengguna)->update(['status' => 'nonaktif']);
        $this->app['auth']->forgetGuards();

        $this->get(route('unit_layanan.profile'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => self::INACTIVE_MESSAGE]);

        $this->get(route('login'))->assertOk();
    }

    public function test_active_account_can_work_even_when_its_instansi_is_inactive(): void
    {
        $instansiLevel1 = $this->createInstansi('Instansi nonaktif', 'nonaktif', 1);
        $level1User = $this->createPengguna($instansiLevel1, 'instansi', 'active-level1-user');
        $unitInstansi = $this->createInstansi('Unit nonaktif', 'nonaktif', 2, $instansiLevel1->id_instansi);
        $unitUser = $this->createPengguna($unitInstansi, 'unit_layanan', 'active-unit-user');

        $this->actingAs($level1User)->get(route('instansi.profile'))->assertOk();
        $this->actingAs($unitUser)->get(route('unit_layanan.profile'))->assertOk();
        $this->requestWithToken($level1User->createToken('level1-token')->plainTextToken)
            ->getJson('/api/user')
            ->assertOk();
        $this->requestWithToken($unitUser->createToken('unit-token')->plainTextToken)
            ->getJson('/api/unit-layanan/profile')
            ->assertOk();
    }

    public function test_reactivated_account_can_log_in_and_receive_a_new_token(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'admin-user');
        $target = $this->createPengguna($this->createInstansi(), 'unit_layanan', 'reactivated-user', 'nonaktif');

        $this->postJson('/api/login', [
            'username' => $target->username,
            'password' => 'correct-password',
        ])->assertUnauthorized();

        $this->actingAs($admin)
            ->put(route('admin.pengguna.toggle_status', $target->id_pengguna))
            ->assertRedirect(route('admin.pengguna.index'));

        $response = $this->postJson('/api/login', [
            'username' => $target->username,
            'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('message', 'Login berhasil');

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $target->id_pengguna,
            'name' => 'api-token',
        ]);
    }

    private function requestWithToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    private function createInstansi(
        string $name = 'Instansi Test',
        string $status = 'aktif',
        int $level = 1,
        ?int $parentId = null
    ): Instansi {
        return Instansi::create([
            'nama_instansi' => $name,
            'level_instansi' => $level,
            'id_instansi_induk' => $parentId,
            'status' => $status,
        ]);
    }

    private function createPengguna(
        ?Instansi $instansi,
        string $roleName,
        string $username,
        string $status = 'aktif'
    ): Pengguna {
        $role = Role::firstOrCreate(['nama_role' => $roleName]);

        return Pengguna::create([
            'id_role' => $role->id_role,
            'id_instansi' => $instansi?->id_instansi,
            'nama_pengguna' => $username,
            'email' => $username.'@example.test',
            'username' => $username,
            'password' => Hash::make('correct-password'),
            'status' => $status,
        ]);
    }
}
