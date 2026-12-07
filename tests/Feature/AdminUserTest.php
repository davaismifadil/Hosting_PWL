<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengujian fitur Super Admin: kelola dan aktif/nonaktifkan akun.
 * Memakai database lokal yang sudah di-seed (php artisan migrate:fresh --seed).
 * DatabaseTransactions membatalkan semua perubahan setelah tiap tes.
 */
class AdminUserTest extends TestCase
{
    use DatabaseTransactions;

    private function buatAdmin(): User
    {
        return User::create([
            'username' => 'admin_uji',
            'password' => Hash::make('admin123'),
            'nama_lengkap' => 'Admin Uji',
            'role' => 'super_admin',
            'created_at' => now(),
        ]);
    }

    public function test_super_admin_login_goes_to_admin_dashboard(): void
    {
        $this->buatAdmin();

        $this->post('/login', ['username' => 'admin_uji', 'password' => 'admin123'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_guest_cannot_open_admin_page(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_open_admin_page(): void
    {
        $dosen = User::where('username', 'dosen1')->first();
        $this->actingAs($dosen)->get('/admin')->assertRedirect(route('dosen.dashboard'));

        $mhs = User::where('username', '230101001')->first();
        $this->actingAs($mhs)->get('/admin')->assertRedirect(route('mahasiswa.dashboard'));
        $this->actingAs($mhs)->post('/admin/users/1/toggle')->assertRedirect(route('mahasiswa.dashboard'));
    }

    public function test_admin_can_see_user_list_and_filter_it(): void
    {
        $admin = $this->buatAdmin();
        $dosen = User::where('username', 'dosen1')->firstOrFail();
        $asprak = User::where('username', 'asprak1')->firstOrFail();

        User::create([
            'username' => 'admin_lain',
            'password' => Hash::make('admin123'),
            'nama_lengkap' => 'Admin Lain',
            'role' => 'super_admin',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Kelola Dosen')
            ->assertSee("/admin/users/{$dosen->id_user}/toggle")
            ->assertSee("/admin/users/{$asprak->id_user}/toggle")
            ->assertDontSee('230101001')
            ->assertDontSee('admin_lain');

        $this->actingAs($admin)->get('/admin?peran=dosen')
            ->assertOk()
            ->assertSee("/admin/users/{$dosen->id_user}/toggle")
            ->assertDontSee("/admin/users/{$asprak->id_user}/toggle");

        $this->actingAs($admin)->get('/admin?peran=asisten_dosen')
            ->assertOk()
            ->assertSee("/admin/users/{$asprak->id_user}/toggle")
            ->assertDontSee("/admin/users/{$dosen->id_user}/toggle");

        $this->actingAs($admin)->get('/admin?q=hendra')
            ->assertOk()
            ->assertSee("/admin/users/{$dosen->id_user}/toggle")
            ->assertDontSee("/admin/users/{$asprak->id_user}/toggle");
    }

    public function test_admin_can_deactivate_and_reactivate_account(): void
    {
        $admin = $this->buatAdmin();
        $asprak = User::where('username', 'asprak1')->first();

        // Nonaktifkan akun Asprak
        $this->actingAs($admin)->post("/admin/users/{$asprak->id_user}/toggle")->assertSessionHas('success');
        $this->assertFalse($asprak->fresh()->isAktif());

        // Akun nonaktif tidak bisa login walau password benar
        auth()->logout();
        $this->post('/login', ['username' => 'asprak1', 'password' => 'asprak'])->assertSessionHas('error');
        $this->assertGuest();

        // Aktifkan kembali, lalu bisa login lagi
        $this->actingAs($admin)->post("/admin/users/{$asprak->id_user}/toggle")->assertSessionHas('success');
        $this->assertTrue($asprak->fresh()->isAktif());

        auth()->logout();
        $this->post('/login', ['username' => 'asprak1', 'password' => 'asprak'])
            ->assertRedirect(route('asprak.dashboard'));
    }

    public function test_admin_cannot_toggle_pure_mahasiswa_or_super_admin(): void
    {
        $admin = $this->buatAdmin();
        $mhs = User::where('username', '230101001')->first();
        $otherAdmin = User::where('username', 'superadmin')->first();

        $this->actingAs($admin)->post("/admin/users/{$mhs->id_user}/toggle")->assertSessionHas('error');
        $this->assertTrue($mhs->fresh()->isAktif());

        if ($otherAdmin) {
            $this->actingAs($admin)->post("/admin/users/{$otherAdmin->id_user}/toggle")->assertSessionHas('error');
            $this->assertTrue($otherAdmin->fresh()->isAktif());
        }
    }

    public function test_dual_role_registered_user_is_synced_and_manageable(): void
    {
        $admin = $this->buatAdmin();
        $dualUser = User::create([
            'username' => '2301010088',
            'password' => Hash::make('rahasia123'),
            'nama_lengkap' => 'Sinta Asprak Terdaftar',
            'prodi' => 'S1 Sistem Informasi',
            'role' => '(mahasiswa, asisten_dosen)',
            'created_at' => now(),
        ]);

        $this->actingAs($admin)->get('/admin?peran=asisten_dosen')
            ->assertOk()
            ->assertSee('2301010088')
            ->assertSee('Sinta Asprak Terdaftar');

        $this->actingAs($admin)->post("/admin/users/{$dualUser->id_user}/toggle")->assertSessionHas('success');
        $this->assertFalse($dualUser->fresh()->isAktif());
    }

    public function test_wrong_password_does_not_reveal_inactive_status(): void
    {
        User::where('username', '230101001')->update(['is_active' => false]);

        $this->post('/login', ['username' => '230101001', 'password' => 'salah']);

        $this->assertStringContainsString('salah', session('error'));
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->post("/admin/users/{$admin->id_user}/toggle")->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isAktif());
    }

    public function test_logged_in_user_is_kicked_out_when_deactivated(): void
    {
        $mhs = User::where('username', '230101001')->first();

        $this->actingAs($mhs)->get('/mahasiswa')->assertOk();

        $mhs->update(['is_active' => false]);

        $this->actingAs($mhs->fresh())->get('/mahasiswa')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_deactivated_user_is_also_blocked_from_forum(): void
    {
        $mhs = User::where('username', '230101001')->first();
        $mhs->update(['is_active' => false]);

        $this->actingAs($mhs->fresh())->get('/forum/1')->assertRedirect(route('login'));
    }
}
