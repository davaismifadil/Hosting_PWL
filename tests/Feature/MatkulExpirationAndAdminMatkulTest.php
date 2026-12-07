<?php

namespace Tests\Feature;

use App\Models\AsistenMatkul;
use App\Models\ForumKomentar;
use App\Models\ForumPostingan;
use App\Models\MataKuliah;
use App\Models\PengumpulanTugas;
use App\Models\PesertaPraktikum;
use App\Models\SupervisiDosen;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MatkulExpirationAndAdminMatkulTest extends TestCase
{
    use DatabaseTransactions;

    private function createExpiredMatkul(User $dosen, string $suffix = 'EXP01'): MataKuliah
    {
        return MataKuliah::create([
            'kode_matkul' => 'EXP-'.$suffix,
            'nama_matkul' => 'Kelas Kedaluwarsa '.$suffix,
            'sks' => 3,
            'kode_gabung' => 'EXP-'.$suffix,
            'id_dosen' => $dosen->id_user,
            'deskripsi' => 'Kelas uji melewati 7 bulan.',
            'created_at' => now()->subMonthsNoOverflow(8),
        ]);
    }

    private function createActiveMatkul(User $dosen, string $suffix = 'ACT01'): MataKuliah
    {
        return MataKuliah::create([
            'kode_matkul' => 'ACT-'.$suffix,
            'nama_matkul' => 'Kelas Aktif '.$suffix,
            'sks' => 3,
            'kode_gabung' => 'ACT-'.$suffix,
            'id_dosen' => $dosen->id_user,
            'deskripsi' => 'Kelas uji masih aktif.',
            'created_at' => now()->subMonthsNoOverflow(2),
        ]);
    }

    public function test_matkul_stays_active_at_exact_7_months_and_expires_after_7_months(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        $dosen = User::where('role', 'dosen')->firstOrFail();

        $matkul = MataKuliah::create([
            'kode_matkul' => 'BOUNDARY-01',
            'nama_matkul' => 'Praktikum Batas Waktu',
            'sks' => 2,
            'kode_gabung' => 'BOUNDARY-01',
            'id_dosen' => $dosen->id_user,
            'created_at' => '2026-05-07 10:00:00',
        ]);

        $this->assertFalse($matkul->isKadaluarsa());
        $this->assertTrue($matkul->isAktif());
        $this->assertTrue(MataKuliah::aktif()->where('id_matkul', $matkul->id_matkul)->exists());
        $this->assertFalse(MataKuliah::kadaluarsa()->where('id_matkul', $matkul->id_matkul)->exists());

        $this->travelTo('2026-12-07 10:00:01');

        $this->assertTrue($matkul->isKadaluarsa());
        $this->assertFalse($matkul->isAktif());
        $this->assertFalse(MataKuliah::aktif()->where('id_matkul', $matkul->id_matkul)->exists());
        $this->assertTrue(MataKuliah::kadaluarsa()->where('id_matkul', $matkul->id_matkul)->exists());
    }

    public function test_dosen_cannot_access_monitoring_supervisi_or_acc_on_expired_matkul(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $asprak = User::where('role', 'asisten_dosen')->firstOrFail();
        $expired = $this->createExpiredMatkul($dosen, 'DOS01');

        $pendingReq = AsistenMatkul::create([
            'id_matkul' => $expired->id_matkul,
            'id_asisten' => $asprak->id_user,
            'status' => 'pending',
            'requested_at' => now()->subMonthsNoOverflow(7),
        ]);

        $supervisi = SupervisiDosen::create([
            'id_matkul' => $expired->id_matkul,
            'id_dosen' => $dosen->id_user,
            'judul' => 'Catatan Lama',
            'catatan' => 'Catatan supervisi sebelum kadaluarsa',
            'status' => 'terkirim',
            'created_at' => now()->subMonthsNoOverflow(7),
            'updated_at' => now()->subMonthsNoOverflow(7),
        ]);

        $this->actingAs($dosen)->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee($expired->kode_matkul)
            ->assertSee('Nonaktif');

        $this->actingAs($dosen)->get(route('dosen.monitoring', $expired->id_matkul))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($dosen)->post(route('dosen.supervisi.add'), [
            'id_matkul' => $expired->id_matkul,
            'judul' => 'Supervisi Baru',
            'catatan' => 'Harusnya ditolak',
        ])->assertRedirect(route('dosen.dashboard'))->assertSessionHas('error');

        $this->assertDatabaseMissing('supervisi_dosen', [
            'id_matkul' => $expired->id_matkul,
            'judul' => 'Supervisi Baru',
        ]);

        $this->actingAs($dosen)->delete(route('dosen.supervisi.delete', [$supervisi->id_supervisi, $expired->id_matkul]))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');
        $this->assertModelExists($supervisi);

        $this->actingAs($dosen)->post(route('dosen.asprak.acc', $pendingReq->id_asisten_matkul))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');
        $this->assertSame('pending', $pendingReq->fresh()->status);

        $this->actingAs($dosen)->post(route('dosen.asprak.reject', $pendingReq->id_asisten_matkul))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');
        $this->assertSame('pending', $pendingReq->fresh()->status);
    }

    public function test_asprak_cannot_join_or_use_grading_and_supervisi_on_expired_matkul(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $asprak = User::where('role', 'asisten_dosen')->firstOrFail();
        $mhs = User::where('username', '230101001')->firstOrFail();

        $expiredJoinable = $this->createExpiredMatkul($dosen, 'ASP01');
        $expiredEnrolled = $this->createExpiredMatkul($dosen, 'ASP02');

        AsistenMatkul::create([
            'id_matkul' => $expiredEnrolled->id_matkul,
            'id_asisten' => $asprak->id_user,
            'status' => 'approved',
            'requested_at' => now()->subMonthsNoOverflow(7),
        ]);

        PesertaPraktikum::create([
            'id_matkul' => $expiredEnrolled->id_matkul,
            'id_mahasiswa' => $mhs->id_user,
            'joined_at' => now()->subMonthsNoOverflow(7),
        ]);

        $supervisi = SupervisiDosen::create([
            'id_matkul' => $expiredEnrolled->id_matkul,
            'id_dosen' => $dosen->id_user,
            'judul' => 'Catatan Supervisi',
            'catatan' => 'Periksa nilai',
            'status' => 'terkirim',
            'created_at' => now()->subMonthsNoOverflow(7),
            'updated_at' => now()->subMonthsNoOverflow(7),
        ]);

        $this->actingAs($asprak)->get(route('asprak.dashboard'))
            ->assertOk()
            ->assertSee($expiredEnrolled->kode_matkul)
            ->assertSee('Nonaktif');

        $this->actingAs($asprak)->post(route('asprak.gabung'), [
            'kode_gabung' => $expiredJoinable->kode_gabung,
        ])->assertRedirect(route('asprak.dashboard'))->assertSessionHas('error');

        $this->assertDatabaseMissing('asisten_matkul', [
            'id_matkul' => $expiredJoinable->id_matkul,
            'id_asisten' => $asprak->id_user,
        ]);

        $this->actingAs($asprak)->get(route('asprak.penilaian', $expiredEnrolled->id_matkul))
            ->assertRedirect(route('asprak.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($asprak)->post(route('asprak.bobot.update'), [
            'id_matkul' => $expiredEnrolled->id_matkul,
            'persentase_absensi' => 20,
            'persentase_tugas' => 20,
            'persentase_quiz' => 20,
            'persentase_uts' => 20,
            'persentase_uas' => 20,
        ])->assertRedirect(route('asprak.dashboard'))->assertSessionHas('error');

        $this->actingAs($asprak)->post(route('asprak.nilai.simpan'), [
            'id_matkul' => $expiredEnrolled->id_matkul,
            'id_mahasiswa' => $mhs->id_user,
            'jumlah_hadir' => 14,
            'jumlah_pertemuan' => 16,
            'nilai_tugas' => 90,
            'nilai_quiz' => 85,
            'nilai_uts' => 80,
            'nilai_uas' => 88,
        ])->assertRedirect(route('asprak.dashboard'))->assertSessionHas('error');

        $this->actingAs($asprak)->post(route('asprak.supervisi.tanggapi'), [
            'id_supervisi' => $supervisi->id_supervisi,
            'id_matkul' => $expiredEnrolled->id_matkul,
            'tanggapan' => 'Siap dilaksanakan',
        ])->assertRedirect(route('asprak.dashboard'))->assertSessionHas('error');
        $this->assertNull($supervisi->fresh()->tanggapan_asdos);
    }

    public function test_mahasiswa_cannot_join_or_view_nilai_on_expired_matkul(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $mhs = User::where('username', '230101001')->firstOrFail();

        $expiredJoinable = $this->createExpiredMatkul($dosen, 'MHS01');
        $expiredEnrolled = $this->createExpiredMatkul($dosen, 'MHS02');

        PesertaPraktikum::create([
            'id_matkul' => $expiredEnrolled->id_matkul,
            'id_mahasiswa' => $mhs->id_user,
            'joined_at' => now()->subMonthsNoOverflow(7),
        ]);

        $this->actingAs($mhs)->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee($expiredEnrolled->kode_matkul)
            ->assertSee('Nonaktif');

        $this->actingAs($mhs)->post(route('mahasiswa.join'), [
            'kode_gabung' => $expiredJoinable->kode_gabung,
        ])->assertRedirect(route('mahasiswa.dashboard'))->assertSessionHas('error');

        $this->assertDatabaseMissing('peserta_praktikum', [
            'id_matkul' => $expiredJoinable->id_matkul,
            'id_mahasiswa' => $mhs->id_user,
        ]);

        $this->actingAs($mhs)->get(route('mahasiswa.nilai', $expiredEnrolled->id_matkul))
            ->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionHas('error');
    }

    public function test_forum_and_all_tugas_actions_are_blocked_on_expired_matkul(): void
    {
        $dosen = User::where('role', 'dosen')->firstOrFail();
        $mhs = User::where('username', '230101001')->firstOrFail();
        $expired = $this->createExpiredMatkul($dosen, 'FRM01');

        $post = ForumPostingan::create([
            'id_matkul' => $expired->id_matkul,
            'id_author' => $dosen->id_user,
            'tipe_post' => 'tugas',
            'judul' => 'Tugas Lama',
            'isi' => 'Isi tugas',
            'is_closed' => false,
            'created_at' => now()->subMonthsNoOverflow(7),
        ]);

        $komentar = ForumKomentar::create([
            'id_post' => $post->id_post,
            'id_user' => $dosen->id_user,
            'isi_komentar' => 'Komentar Lama',
            'created_at' => now()->subMonthsNoOverflow(7),
        ]);

        $submission = PengumpulanTugas::create([
            'id_post' => $post->id_post,
            'id_mahasiswa' => $mhs->id_user,
            'file_path' => 'DUMMY_OLD.pdf',
            'catatan_mahasiswa' => 'Catatan awal',
            'submitted_at' => now()->subMonthsNoOverflow(7),
            'status_submit' => 'tepat_waktu',
        ]);

        $this->actingAs($dosen)->get(route('forum.index', $expired->id_matkul))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($dosen)->post(route('forum.post.create'), [
            'id_matkul' => $expired->id_matkul,
            'tipe_post' => 'pengumuman',
            'judul' => 'Postingan Ditolak',
            'isi' => 'Tidak boleh tersimpan',
        ])->assertRedirect(route('dosen.dashboard'))->assertSessionHas('error');
        $this->assertDatabaseMissing('forum_postingan', ['judul' => 'Postingan Ditolak']);

        $this->actingAs($dosen)->put(route('forum.post.update', $post->id_post), [
            'judul' => 'Tugas Diubah',
            'isi' => 'Tidak boleh berubah',
        ])->assertRedirect(route('dosen.dashboard'))->assertSessionHas('error');
        $this->assertSame('Tugas Lama', $post->fresh()->judul);

        $this->actingAs($dosen)->post(route('forum.lock.toggle', [$post->id_post, $expired->id_matkul]))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');
        $this->assertFalse((bool) $post->fresh()->is_closed);

        $this->actingAs($dosen)->post(route('forum.comment.add'), [
            'id_post' => $post->id_post,
            'id_matkul' => $expired->id_matkul,
            'isi_komentar' => 'Komentar Ditolak',
        ])->assertRedirect(route('dosen.dashboard'))->assertSessionHas('error');
        $this->assertDatabaseMissing('forum_komentar', ['isi_komentar' => 'Komentar Ditolak']);

        $this->actingAs($dosen)->delete(route('forum.comment.delete', $komentar->id_komentar))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');
        $this->assertModelExists($komentar);

        $this->actingAs($dosen)->get(route('forum.detail_tugas', $post->id_post))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($dosen)->post(route('forum.tugas.grade'), [
            'id_pengumpulan' => $submission->id_pengumpulan,
            'id_post' => $post->id_post,
            'nilai' => 95,
        ])->assertRedirect(route('dosen.dashboard'))->assertSessionHas('error');
        $this->assertNull($submission->fresh()->nilai);

        $this->actingAs($dosen)->delete(route('forum.post.delete', $post->id_post))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');
        $this->assertModelExists($post);

        $this->actingAs($mhs)->post(route('forum.tugas.submit'), [
            'id_post' => $post->id_post,
            'id_matkul' => $expired->id_matkul,
            'file_tugas' => UploadedFile::fake()->create('tugas.pdf', 10),
        ])->assertRedirect(route('mahasiswa.dashboard'))->assertSessionHas('error');

        $this->actingAs($mhs)->put(route('forum.tugas.update', $submission->id_pengumpulan), [
            'id_matkul' => $expired->id_matkul,
            'catatan_mahasiswa' => 'Berubah',
        ])->assertRedirect(route('mahasiswa.dashboard'))->assertSessionHas('error');
        $this->assertSame('Catatan awal', $submission->fresh()->catatan_mahasiswa);

        $this->actingAs($mhs)->delete(route('forum.tugas.delete', $submission->id_pengumpulan))
            ->assertRedirect(route('mahasiswa.dashboard'))
            ->assertSessionHas('error');
        $this->assertModelExists($submission);
    }

    public function test_super_admin_can_monitor_filter_and_delete_matkul(): void
    {
        $admin = User::where('role', 'super_admin')->firstOrFail();
        $dosen = User::where('role', 'dosen')->firstOrFail();

        $active = $this->createActiveMatkul($dosen, 'ADM01');
        $expired = $this->createExpiredMatkul($dosen, 'ADM02');

        ForumPostingan::create([
            'id_matkul' => $expired->id_matkul,
            'id_author' => $dosen->id_user,
            'tipe_post' => 'pengumuman',
            'judul' => 'Postingan Terkait Kelas',
            'isi' => 'Akan terhapus cascade',
            'created_at' => now()->subMonthsNoOverflow(7),
        ]);

        $this->actingAs($dosen)->get(route('admin.matkul'))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($admin)->get('/admin/matkul?status_matkul=aktif')
            ->assertOk()
            ->assertSee($active->kode_matkul)
            ->assertDontSee($expired->kode_matkul);

        $this->actingAs($admin)->get('/admin/matkul?status_matkul=nonaktif')
            ->assertOk()
            ->assertSee($expired->kode_matkul)
            ->assertDontSee($active->kode_matkul);

        $this->actingAs($admin)->get('/admin/matkul?q_matkul='.urlencode($expired->nama_matkul))
            ->assertOk()
            ->assertSee($expired->kode_matkul)
            ->assertDontSee($active->kode_matkul);

        $this->actingAs($dosen)->delete(route('admin.matkul.delete', $expired->id_matkul))
            ->assertRedirect(route('dosen.dashboard'))
            ->assertSessionHas('error');
        $this->assertModelExists($expired);

        $this->actingAs($admin)->delete(route('admin.matkul.delete', $expired->id_matkul))
            ->assertRedirect(route('admin.matkul'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('mata_kuliah', ['id_matkul' => $expired->id_matkul]);
        $this->assertDatabaseMissing('forum_postingan', ['id_matkul' => $expired->id_matkul]);
    }
}
