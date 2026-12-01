<?php

namespace Tests\Feature;

use App\Models\Instansi;
use App\Models\Pelayanan;
use App\Models\Pengguna;
use App\Models\Role;
use App\Models\Sk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InactiveInstansiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_can_login_and_open_work_page_when_parent_instansi_is_inactive(): void
    {
        $parent = $this->createInstansi('Instansi Induk', 1, 'nonaktif');
        $unit = $this->createInstansi('Unit Layanan', 2, 'aktif', $parent);
        $user = $this->createPengguna($unit, 'unit_layanan', 'aktif', 'unit-user');

        $this->post(route('login.submit'), [
            'username' => $user->username,
            'password' => 'password-123',
        ])->assertRedirect(route('unit_layanan.profile'));

        $this->get(route('unit_layanan.profile'))->assertOk();
    }

    public function test_level_one_account_can_login_when_its_instansi_is_inactive(): void
    {
        $instansi = $this->createInstansi('Instansi Nonaktif', 1, 'nonaktif');
        $user = $this->createPengguna($instansi, 'instansi', 'aktif', 'level-one-user');

        $this->post(route('login.submit'), [
            'username' => $user->username,
            'password' => 'password-123',
        ])->assertRedirect(route('instansi.profile'));

        $this->get(route('instansi.profile'))->assertOk();
    }

    public function test_unit_cannot_submit_sk_when_parent_instansi_is_inactive(): void
    {
        $parent = $this->createInstansi('Induk Nonaktif', 1, 'nonaktif');
        $this->createPengguna($parent, 'instansi', 'aktif', 'active-parent-user');
        $unit = $this->createInstansi('Unit Aktif', 2, 'aktif', $parent);
        $user = $this->createPengguna($unit, 'unit_layanan', 'aktif', 'submit-user');
        $sk = $this->createSkWithService($unit);

        $this->actingAs($user)
            ->post(route('unit_layanan.sk.submit', $sk))
            ->assertStatus(422)
            ->assertSeeText('SK tidak dapat dikirim karena instansi induk sedang nonaktif atau belum memiliki akun aktif. Hubungi administrator.');

        $this->assertDatabaseHas('sk', ['id' => $sk->id, 'review_status' => Sk::REVIEW_DRAFT]);
    }

    public function test_unit_cannot_submit_sk_when_parent_has_no_active_accounts(): void
    {
        $parent = $this->createInstansi('Induk Tanpa Akun Aktif', 1, 'aktif');
        $this->createPengguna($parent, 'instansi', 'nonaktif', 'inactive-parent-user');
        $unit = $this->createInstansi('Unit Aktif', 2, 'aktif', $parent);
        $user = $this->createPengguna($unit, 'unit_layanan', 'aktif', 'submit-no-parent-user');
        $sk = $this->createSkWithService($unit);

        $this->actingAs($user)
            ->post(route('unit_layanan.sk.submit', $sk))
            ->assertStatus(422)
            ->assertSeeText('SK tidak dapat dikirim karena instansi induk sedang nonaktif atau belum memiliki akun aktif. Hubungi administrator.');

        $this->assertDatabaseHas('sk', ['id' => $sk->id, 'review_status' => Sk::REVIEW_DRAFT]);
    }

    public function test_unit_can_submit_sk_when_parent_is_active_and_has_an_active_account(): void
    {
        $parent = $this->createInstansi('Induk Aktif', 1, 'aktif');
        $this->createPengguna($parent, 'instansi', 'aktif', 'active-parent-submit-user');
        $unit = $this->createInstansi('Unit Aktif', 2, 'aktif', $parent);
        $user = $this->createPengguna($unit, 'unit_layanan', 'aktif', 'submit-valid-user');
        $sk = $this->createSkWithService($unit);

        $this->actingAs($user)
            ->post(route('unit_layanan.sk.submit', $sk))
            ->assertRedirect(route('unit_layanan.sk.index'))
            ->assertSessionHas('success', 'SK berhasil dikirim ke Admin untuk diperiksa.');

        $this->assertDatabaseHas('sk', ['id' => $sk->id, 'review_status' => Sk::REVIEW_PENDING_ADMIN]);
    }

    public function test_admin_cannot_forward_sk_to_inactive_destination(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin-inactive-target');
        $parent = $this->createInstansi('Induk Nonaktif', 1, 'nonaktif');
        $this->createPengguna($parent, 'instansi', 'aktif', 'active-user-inactive-target');
        $unit = $this->createInstansi('Unit Pemilik SK', 2, 'aktif', $parent);
        $sk = $this->createSkWithService($unit, Sk::REVIEW_PENDING_ADMIN);

        $this->actingAs($admin)
            ->put(route('admin.sk.forward', $sk))
            ->assertStatus(422)
            ->assertSeeText('Instansi tujuan belum aktif.');

        $this->assertDatabaseHas('sk', ['id' => $sk->id, 'review_status' => Sk::REVIEW_PENDING_ADMIN]);
    }

    public function test_admin_cannot_forward_sk_to_active_instansi_without_an_active_account(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin-no-target-account');
        $target = $this->createInstansi('Induk Tanpa Akun Aktif', 1, 'aktif');
        $this->createPengguna($target, 'instansi', 'nonaktif', 'inactive-target-account');
        $unit = $this->createInstansi('Unit Pemilik SK', 2, 'aktif', $target);
        $sk = $this->createSkWithService($unit, Sk::REVIEW_PENDING_ADMIN);

        $this->actingAs($admin)
            ->put(route('admin.sk.forward', $sk))
            ->assertStatus(422)
            ->assertSeeText('Instansi tujuan belum memiliki akun aktif.');

        $this->assertDatabaseHas('sk', ['id' => $sk->id, 'review_status' => Sk::REVIEW_PENDING_ADMIN]);
    }

    public function test_admin_cannot_forward_level_one_owned_sk_without_an_active_account_at_its_own_instansi(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin-level-one-no-account');
        $ownerAndTarget = $this->createInstansi('Instansi Pemilik SK', 1, 'aktif');
        $this->createPengguna($ownerAndTarget, 'instansi', 'nonaktif', 'inactive-own-target-account');
        $sk = $this->createSkWithService($ownerAndTarget, Sk::REVIEW_PENDING_ADMIN);

        $this->actingAs($admin)
            ->put(route('admin.sk.forward', $sk))
            ->assertStatus(422)
            ->assertSeeText('Instansi tujuan belum memiliki akun aktif.');

        $this->assertDatabaseHas('sk', ['id' => $sk->id, 'review_status' => Sk::REVIEW_PENDING_ADMIN]);
    }

    public function test_admin_can_forward_sk_when_destination_and_account_are_active(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin-valid-target');
        $target = $this->createInstansi('Induk Aktif', 1, 'aktif');
        $this->createPengguna($target, 'instansi', 'aktif', 'active-target-account');
        $unit = $this->createInstansi('Unit Pemilik SK', 2, 'aktif', $target);
        $sk = $this->createSkWithService($unit, Sk::REVIEW_PENDING_ADMIN);

        $this->actingAs($admin)
            ->put(route('admin.sk.forward', $sk))
            ->assertRedirect(route('admin.sk.index'));

        $this->assertDatabaseHas('sk', ['id' => $sk->id, 'review_status' => Sk::REVIEW_PENDING_INSTANSI]);
    }

    public function test_admin_can_forward_level_one_owned_sk_to_itself_when_active_account_exists(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin-level-one-valid');
        $ownerAndTarget = $this->createInstansi('Instansi Pemilik SK', 1, 'aktif');
        $this->createPengguna($ownerAndTarget, 'instansi', 'aktif', 'active-own-target-account');
        $sk = $this->createSkWithService($ownerAndTarget, Sk::REVIEW_PENDING_ADMIN);

        $this->actingAs($admin)
            ->put(route('admin.sk.forward', $sk))
            ->assertRedirect(route('admin.sk.index'));

        $this->assertDatabaseHas('sk', ['id' => $sk->id, 'review_status' => Sk::REVIEW_PENDING_INSTANSI]);
    }

    public function test_admin_can_return_stuck_forwarded_sk_with_message_visible_to_unit(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin-return-stuck');
        $parent = $this->createInstansi('Induk Menjadi Nonaktif', 1, 'nonaktif');
        $unit = $this->createInstansi('Unit Pemilik SK', 2, 'aktif', $parent);
        $unitUser = $this->createPengguna($unit, 'unit_layanan', 'aktif', 'unit-stuck-owner');
        $sk = $this->createSkWithService($unit, Sk::REVIEW_PENDING_INSTANSI);
        $message = 'Tujuan sedang nonaktif. SK dikembalikan ke unit dan dapat dikirim kembali setelah induk aktif.';

        $this->actingAs($admin)
            ->get(route('admin.sk.index'))
            ->assertOk()
            ->assertSeeText('Tujuan nonaktif / tanpa akun aktif')
            ->assertSeeText($sk->no_sk);

        $this->get(route('admin.sk.show', $sk))->assertOk();

        $this->put(route('admin.sk.return', $sk), [
            'review_comment' => $message,
            'return_to' => 'detail',
        ])->assertRedirect(route('admin.sk.show', $sk));

        $this->assertDatabaseHas('sk', [
            'id' => $sk->id,
            'review_status' => Sk::REVIEW_NEEDS_CHANGES,
            'review_comment' => $message,
        ]);
        $this->assertDatabaseHas('sk_messages', [
            'sk_id' => $sk->id,
            'sender_role' => 'admin',
            'message' => $message,
        ]);

        $this->actingAs($unitUser)
            ->get(route('unit_layanan.sk.index'))
            ->assertOk()
            ->assertSeeText($message);
    }

    public function test_admin_marks_forwarded_sk_when_destination_has_no_active_accounts(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin-no-active-destination');
        $parent = $this->createInstansi('Induk Tanpa Akun Aktif', 1, 'aktif');
        $this->createPengguna($parent, 'instansi', 'nonaktif', 'inactive-destination-account');
        $unit = $this->createInstansi('Unit Pemilik SK', 2, 'aktif', $parent);
        $sk = $this->createSkWithService($unit, Sk::REVIEW_PENDING_INSTANSI);

        $this->actingAs($admin)
            ->get(route('admin.sk.index'))
            ->assertOk()
            ->assertSeeText('Tujuan nonaktif / tanpa akun aktif')
            ->assertSeeText($sk->no_sk);

        $this->get(route('admin.sk.show', $sk))->assertOk();
    }

    public function test_instansi_can_open_sk_pending_approval_from_inactive_unit(): void
    {
        $parent = $this->createInstansi('Induk Aktif', 1, 'aktif');
        $instansiUser = $this->createPengguna($parent, 'instansi', 'aktif', 'instansi-review-user');
        $unit = $this->createInstansi('Unit Nonaktif', 2, 'nonaktif', $parent);
        $sk = $this->createSkWithService($unit, Sk::REVIEW_PENDING_INSTANSI);

        $this->actingAs($instansiUser)
            ->get(route('instansi.sk.index'))
            ->assertOk()
            ->assertSeeText('Unit Nonaktif');

        $this->get(route('instansi.pelayanan_sk.show', $unit))
            ->assertOk()
            ->assertSeeText($sk->no_sk);
    }

    public function test_api_registration_rejects_inactive_or_mismatched_instansi_and_accepts_valid_selection(): void
    {
        Role::firstOrCreate(['nama_role' => 'instansi']);
        Role::firstOrCreate(['nama_role' => 'unit_layanan']);
        $activeParent = $this->createInstansi('Induk Aktif', 1, 'aktif');
        $inactiveParent = $this->createInstansi('Induk Nonaktif', 1, 'nonaktif');
        $activeUnit = $this->createInstansi('Unit Aktif', 2, 'aktif', $activeParent);
        $inactiveUnit = $this->createInstansi('Unit Nonaktif', 2, 'nonaktif', $activeParent);
        $otherUnit = $this->createInstansi('Unit Induk Lain', 2, 'aktif', $inactiveParent);

        $this->postJson('/api/register', [
            'level_akun' => 1,
            'instansi_level_1' => $inactiveParent->id_instansi,
            'email' => 'inactive-parent@example.test',
        ])->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors'])
            ->assertJsonValidationErrors(['instansi_level_1']);

        $this->postJson('/api/register', [
            'level_akun' => 2,
            'instansi_level_1' => $activeParent->id_instansi,
            'instansi_level_2' => $inactiveUnit->id_instansi,
            'email' => 'inactive-unit@example.test',
        ])->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors'])
            ->assertJsonValidationErrors(['instansi_level_2']);

        $this->postJson('/api/register', [
            'level_akun' => 2,
            'instansi_level_1' => $activeParent->id_instansi,
            'instansi_level_2' => $otherUnit->id_instansi,
            'email' => 'wrong-parent@example.test',
        ])->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors'])
            ->assertJsonValidationErrors(['instansi_level_2']);

        $this->postJson('/api/register', [
            'level_akun' => 1,
            'instansi_level_1' => $activeUnit->id_instansi,
            'email' => 'level-one-with-unit-id@example.test',
        ])->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors'])
            ->assertJsonValidationErrors(['instansi_level_1']);

        $this->postJson('/api/register', [
            'level_akun' => 2,
            'instansi_level_1' => $activeParent->id_instansi,
            'instansi_level_2' => $activeParent->id_instansi,
            'email' => 'level-two-with-parent-id@example.test',
        ])->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors'])
            ->assertJsonValidationErrors(['instansi_level_2']);

        $this->postJson('/api/register', [
            'level_akun' => 2,
            'instansi_level_1' => $activeParent->id_instansi,
            'instansi_level_2' => $activeUnit->id_instansi,
            'email' => 'valid-unit@example.test',
        ])->assertCreated()
            ->assertJsonPath('message', 'Pengajuan akun berhasil dikirim. Menunggu persetujuan admin.');

        $this->assertDatabaseHas('pengguna', [
            'email' => 'valid-unit@example.test',
            'id_instansi' => $activeUnit->id_instansi,
            'status' => 'pending',
        ]);
    }

    public function test_web_registration_hides_and_rejects_inactive_instansi(): void
    {
        $activeParent = $this->createInstansi('Induk Aktif', 1, 'aktif');
        $inactiveParent = $this->createInstansi('Induk Rahasia Nonaktif', 1, 'nonaktif');
        $inactiveUnit = $this->createInstansi('Unit Rahasia Nonaktif', 2, 'nonaktif', $activeParent);

        $this->get(route('register'))
            ->assertOk()
            ->assertSeeText('Induk Aktif')
            ->assertDontSeeText('Induk Rahasia Nonaktif')
            ->assertDontSeeText('Unit Rahasia Nonaktif');

        $this->from(route('register'))
            ->post(route('register.submit'), [
                'level_akun' => 1,
                'instansi_level_1' => $inactiveParent->id_instansi,
                'email' => 'inactive-web-parent@example.test',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['instansi_level_1']);

        $this->from(route('register'))
            ->post(route('register.submit'), [
                'level_akun' => 2,
                'instansi_level_1' => $activeParent->id_instansi,
                'instansi_level_2' => $inactiveUnit->id_instansi,
                'email' => 'inactive-web-unit@example.test',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['instansi_level_2']);
    }

    private function createInstansi(
        string $name,
        int $level,
        string $status,
        ?Instansi $parent = null
    ): Instansi {
        return Instansi::create([
            'id_instansi_induk' => $parent?->id_instansi,
            'nama_instansi' => $name,
            'level_instansi' => $level,
            'status' => $status,
        ]);
    }

    private function createPengguna(
        ?Instansi $instansi,
        string $roleName,
        string $status,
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
            'status' => $status,
        ]);
    }

    private function createSkWithService(Instansi $owner, string $reviewStatus = Sk::REVIEW_DRAFT): Sk
    {
        $sk = Sk::create([
            'id_instansi' => $owner->id_instansi,
            'no_sk' => 'SK-'.$owner->id_instansi.'-'.uniqid(),
            'tanggal_sk' => '2026-01-01',
            'review_status' => $reviewStatus,
            'submitted_at' => $reviewStatus === Sk::REVIEW_DRAFT ? null : now(),
        ]);
        $pelayanan = Pelayanan::create([
            'id_instansi' => $owner->id_instansi,
            'nama_layanan' => 'Layanan '.$owner->nama_instansi,
        ]);
        $sk->pelayanan()->attach($pelayanan->id);

        return $sk;
    }
}
