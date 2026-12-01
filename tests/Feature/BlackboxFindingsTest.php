<?php

namespace Tests\Feature;

use App\Mail\AkunDisetujuiMail;
use App\Mail\PasswordDiaturUlangMail;
use App\Models\Instansi;
use App\Models\Pelayanan;
use App\Models\Pengguna;
use App\Models\Role;
use App\Models\Sk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BlackboxFindingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_login_does_not_disclose_account_status_before_password_is_verified(): void
    {
        $instansi = $this->createInstansi();
        $pending = $this->createPengguna($instansi, 'instansi', 'pending', 'pending@example.test', 'akun-pending');
        $nonaktif = $this->createPengguna($instansi, 'instansi', 'nonaktif', 'nonaktif@example.test', 'akun-nonaktif');

        foreach ([
            [$pending, 'Akun Anda masih menunggu persetujuan admin.'],
            [$nonaktif, 'Akun Anda telah dinonaktifkan. Silakan hubungi admin.'],
        ] as [$pengguna, $statusMessage]) {
            $this->from(route('login'))
                ->post(route('login.submit'), [
                    'username' => $pengguna->username,
                    'password' => 'wrong-password',
                ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors(['username' => 'Username/email atau kata sandi salah']);

            $this->from(route('login'))
                ->post(route('login.submit'), [
                    'username' => $pengguna->username,
                    'password' => 'correct-password',
                ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors(['username' => $statusMessage]);
        }
    }

    public function test_api_login_returns_status_specific_401_errors_only_after_password_verification(): void
    {
        $instansi = $this->createInstansi();
        $pending = $this->createPengguna($instansi, 'instansi', 'pending', 'pending@example.test', 'api-pending');
        $nonaktif = $this->createPengguna($instansi, 'instansi', 'nonaktif', 'nonaktif@example.test', 'api-nonaktif');

        foreach ([
            [$pending, 'Akun Anda masih menunggu persetujuan admin.'],
            [$nonaktif, 'Akun Anda telah dinonaktifkan. Silakan hubungi admin.'],
        ] as [$pengguna, $statusMessage]) {
            $this->postJson('/api/login', [
                'username' => $pengguna->username,
                'password' => 'wrong-password',
            ])->assertUnauthorized()
                ->assertJsonPath('message', 'Username/email atau kata sandi salah')
                ->assertJsonPath('errors.username.0', 'Username/email atau kata sandi salah');

            $this->postJson('/api/login', [
                'username' => $pengguna->username,
                'password' => 'correct-password',
            ])->assertUnauthorized()
                ->assertJsonPath('message', $statusMessage)
                ->assertJsonPath('errors.username.0', $statusMessage);
        }
    }

    public function test_approval_email_has_expected_recipient_sender_subject_and_plain_text(): void
    {
        Mail::fake();
        config([
            'mail.from.address' => 'asap-test@batam.go.id',
            'mail.from.name' => 'ASAP Pemko Batam',
        ]);

        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin@example.test', 'admin-user');
        $instansi = $this->createInstansi('Dinas Uji');
        $pengajuan = $this->createPengguna($instansi, 'instansi', 'pending', 'pemohon@example.test', null, null);

        $this->actingAs($admin)
            ->put(route('admin.instansi_pengajuan.update', $pengajuan->id_pengguna), ['keputusan' => 'disetujui'])
            ->assertRedirect(route('admin.instansi_pengajuan.index'));

        Mail::assertSent(AkunDisetujuiMail::class, function (AkunDisetujuiMail $mail) use ($pengajuan): bool {
            $mail->assertSeeInHtml('ASAP')
                ->assertSeeInHtml('Pemko Batam')
                ->assertSeeInHtml('Jangan bagikan password ini kepada pihak lain.')
                ->assertSeeInText('ASAP')
                ->assertSeeInText('Pemko Batam')
                ->assertSeeInText('Jangan bagikan password ini kepada pihak lain.')
                ->assertSeeInText($pengajuan->fresh()->username.'2026');

            return $mail->hasTo('pemohon@example.test')
                && $mail->subject === 'Informasi akun ASAP - Pemko Batam'
                && ($mail->from[0]['address'] ?? null) === 'asap-test@batam.go.id'
                && ($mail->from[0]['name'] ?? null) === 'ASAP Pemko Batam';
        });
    }

    public function test_password_reset_email_has_expected_recipient_sender_subject_and_plain_text(): void
    {
        Mail::fake();
        config([
            'mail.from.address' => 'asap-test@batam.go.id',
            'mail.from.name' => 'ASAP Pemko Batam',
        ]);

        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin@example.test', 'admin-user');
        $instansi = $this->createInstansi();
        $pengguna = $this->createPengguna($instansi, 'instansi', 'aktif', 'pemilik@example.test', 'pemilik');

        $this->actingAs($admin)
            ->post(route('admin.pengguna.reset_password', $pengguna->id_pengguna))
            ->assertRedirect(route('admin.pengguna.index'));

        Mail::assertSent(PasswordDiaturUlangMail::class, function (PasswordDiaturUlangMail $mail): bool {
            $mail->assertSeeInHtml('ASAP')
                ->assertSeeInHtml('Pemko Batam')
                ->assertSeeInHtml('Jangan bagikan password ini kepada pihak lain.')
                ->assertSeeInText('ASAP')
                ->assertSeeInText('Pemko Batam')
                ->assertSeeInText('Jangan bagikan password ini kepada pihak lain.')
                ->assertSeeInText('pemilik2026');

            return $mail->hasTo('pemilik@example.test')
                && $mail->subject === 'Informasi akun ASAP - Pemko Batam'
                && ($mail->from[0]['address'] ?? null) === 'asap-test@batam.go.id'
                && ($mail->from[0]['name'] ?? null) === 'ASAP Pemko Batam';
        });
    }

    public function test_deleting_one_of_two_instansi_accounts_preserves_instansi_data_and_other_account(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin@example.test', 'admin-user');
        $instansi = $this->createInstansi();
        $deleted = $this->createPengguna($instansi, 'instansi', 'aktif', 'first@example.test', 'first-account');
        $remaining = $this->createPengguna($instansi, 'unit_layanan', 'aktif', 'second@example.test', 'second-account');
        $sk = Sk::create([
            'id_instansi' => $instansi->id_instansi,
            'no_sk' => 'SK-TEST-1',
            'tanggal_sk' => '2026-01-01',
        ]);
        $pelayanan = Pelayanan::create([
            'id_instansi' => $instansi->id_instansi,
            'nama_layanan' => 'Layanan Uji',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.pengguna.destroy', $deleted->id_pengguna))
            ->assertRedirect(route('admin.pengguna.index'));

        $this->assertDatabaseMissing('pengguna', ['id_pengguna' => $deleted->id_pengguna]);
        $this->assertDatabaseHas('pengguna', ['id_pengguna' => $remaining->id_pengguna]);
        $this->assertDatabaseHas('sk', ['id' => $sk->id]);
        $this->assertDatabaseHas('pelayanan', ['id' => $pelayanan->id]);
    }

    public function test_deleting_last_instansi_account_deletes_instansi_sk_and_services(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin@example.test', 'admin-user');
        $instansi = $this->createInstansi();
        $lastAccount = $this->createPengguna($instansi, 'instansi', 'aktif', 'last@example.test', 'last-account');
        $sk = Sk::create([
            'id_instansi' => $instansi->id_instansi,
            'no_sk' => 'SK-TEST-2',
            'tanggal_sk' => '2026-01-02',
        ]);
        $pelayanan = Pelayanan::create([
            'id_instansi' => $instansi->id_instansi,
            'nama_layanan' => 'Layanan Terakhir',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.pengguna.destroy', $lastAccount->id_pengguna))
            ->assertRedirect(route('admin.pengguna.index'));

        $this->assertDatabaseMissing('pengguna', ['id_pengguna' => $lastAccount->id_pengguna]);
        $this->assertDatabaseMissing('sk', ['id' => $sk->id]);
        $this->assertDatabaseMissing('pelayanan', ['id' => $pelayanan->id]);
    }

    public function test_deleting_an_admin_account_remains_forbidden(): void
    {
        $currentAdmin = $this->createPengguna(null, 'admin', 'aktif', 'current@example.test', 'current-admin');
        $targetAdmin = $this->createPengguna(null, 'admin', 'aktif', 'target@example.test', 'target-admin');

        $this->actingAs($currentAdmin)
            ->delete(route('admin.pengguna.destroy', $targetAdmin->id_pengguna))
            ->assertForbidden();

        $this->assertDatabaseHas('pengguna', ['id_pengguna' => $targetAdmin->id_pengguna]);
    }

    public function test_delete_confirmation_distinguishes_last_and_non_last_instansi_accounts(): void
    {
        $admin = $this->createPengguna(null, 'admin', 'aktif', 'admin@example.test', 'admin-user');
        $instansi = $this->createInstansi();
        $this->createPengguna($instansi, 'instansi', 'aktif', 'first@example.test', 'first-account');

        $this->actingAs($admin)
            ->get(route('admin.pengguna.index'))
            ->assertOk()
            ->assertSeeText('Ini akun terakhir instansi. SK dan layanan instansi akan ikut terhapus.')
            ->assertDontSeeText('SK dan layanan instansi tetap ada. Hanya akun ini yang dihapus.');

        $this->createPengguna($instansi, 'unit_layanan', 'aktif', 'second@example.test', 'second-account');

        $this->get(route('admin.pengguna.index'))
            ->assertOk()
            ->assertSeeText('SK dan layanan instansi tetap ada. Hanya akun ini yang dihapus.')
            ->assertDontSeeText('Ini akun terakhir instansi. SK dan layanan instansi akan ikut terhapus.');
    }

    private function createInstansi(string $name = 'Dinas Contoh'): Instansi
    {
        return Instansi::create([
            'nama_instansi' => $name,
            'level_instansi' => 1,
            'status' => 'aktif',
        ]);
    }

    private function createPengguna(
        ?Instansi $instansi,
        string $roleName,
        string $status,
        string $email,
        ?string $username,
        ?string $password = 'correct-password'
    ): Pengguna {
        $role = Role::firstOrCreate(['nama_role' => $roleName]);

        return Pengguna::create([
            'id_role' => $role->id_role,
            'id_instansi' => $instansi?->id_instansi,
            'nama_pengguna' => $username ?? $roleName,
            'email' => $email,
            'username' => $username,
            'password' => $password === null ? null : Hash::make($password),
            'status' => $status,
        ]);
    }
}
