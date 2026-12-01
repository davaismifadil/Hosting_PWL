<?php

namespace Tests\Feature;

use App\Models\ForumKomentar;
use App\Models\ForumPostingan;
use App\Models\MataKuliah;
use App\Models\PengumpulanTugas;
use App\Models\User;
use Tests\TestCase;

class ForumFeatureTest extends TestCase
{
    public function test_comment_submission_redirects_cleanly_without_error(): void
    {
        $dosen = User::where('role', 'dosen')->first();
        $this->actingAs($dosen);

        $matkul = MataKuliah::where('id_dosen', $dosen->id_user)->first();
        if (! $matkul) {
            $matkul = MataKuliah::create([
                'kode_matkul' => 'TEST_MK_'.time(),
                'nama_matkul' => 'Praktikum Pengujian Forum',
                'sks' => 3,
                'kode_gabung' => 'TEST_MK_'.time(),
                'id_dosen' => $dosen->id_user,
            ]);
        }

        $post = ForumPostingan::create([
            'id_matkul' => $matkul->id_matkul,
            'id_author' => $dosen->id_user,
            'tipe_post' => 'pengumuman',
            'judul' => 'Uji Coba Postingan',
            'isi' => 'Konten untuk pengujian komentar',
            'created_at' => now(),
        ]);

        // Kirim komentar
        $response = $this->post(route('forum.comment.add'), [
            'id_post' => $post->id_post,
            'id_matkul' => $matkul->id_matkul,
            'isi_komentar' => 'Halo, ini komentar uji coba otomatis.',
        ]);

        // Verifikasi tidak terjadi 500 error / QueryException
        $response->assertStatus(302);
        $response->assertSessionHas('success');
        $this->assertStringContainsString('#post-'.$post->id_post, $response->headers->get('Location'));
        $this->assertStringNotContainsString('%23post-', $response->headers->get('Location'));

        // Cek database
        $this->assertDatabaseHas('forum_komentar', [
            'id_post' => $post->id_post,
            'id_user' => $dosen->id_user,
            'isi_komentar' => 'Halo, ini komentar uji coba otomatis.',
        ]);
    }

    public function test_dosen_can_edit_post(): void
    {
        $dosen = User::where('role', 'dosen')->first();
        $this->actingAs($dosen);

        $matkul = MataKuliah::where('id_dosen', $dosen->id_user)->first();

        $post = ForumPostingan::create([
            'id_matkul' => $matkul->id_matkul,
            'id_author' => $dosen->id_user,
            'tipe_post' => 'materi',
            'judul' => 'Judul Awal',
            'isi' => 'Isi materi awal',
            'created_at' => now(),
        ]);

        $response = $this->put(route('forum.post.update', $post->id_post), [
            'judul' => 'Judul Telah Diperbarui',
            'isi' => 'Isi materi yang telah diupdate dengan sukses.',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('forum_postingan', [
            'id_post' => $post->id_post,
            'judul' => 'Judul Telah Diperbarui',
            'isi' => 'Isi materi yang telah diupdate dengan sukses.',
        ]);
    }

    public function test_dosen_can_delete_post(): void
    {
        $dosen = User::where('role', 'dosen')->first();
        $this->actingAs($dosen);

        $matkul = MataKuliah::where('id_dosen', $dosen->id_user)->first();

        $post = ForumPostingan::create([
            'id_matkul' => $matkul->id_matkul,
            'id_author' => $dosen->id_user,
            'tipe_post' => 'pengumuman',
            'judul' => 'Post Untuk Dihapus',
            'isi' => 'Isi postingan ini akan segera dihapus',
            'created_at' => now(),
        ]);

        $response = $this->delete(route('forum.post.delete', $post->id_post));

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('forum_postingan', [
            'id_post' => $post->id_post,
        ]);
    }

    public function test_delete_comment(): void
    {
        $dosen = User::where('role', 'dosen')->first();
        $this->actingAs($dosen);

        $matkul = MataKuliah::where('id_dosen', $dosen->id_user)->first();
        $post = ForumPostingan::where('id_matkul', $matkul->id_matkul)->first();

        $komentar = ForumKomentar::create([
            'id_post' => $post->id_post,
            'id_user' => $dosen->id_user,
            'isi_komentar' => 'Komentar untuk dihapus',
            'created_at' => now(),
        ]);

        $response = $this->delete(route('forum.comment.delete', $komentar->id_komentar));

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('forum_komentar', [
            'id_komentar' => $komentar->id_komentar,
        ]);
    }

    public function test_mahasiswa_can_view_edit_and_delete_submission_with_catatan(): void
    {
        $mhs = User::where('role', 'mahasiswa')->first();
        $dosen = User::where('role', 'dosen')->first();

        $matkul = MataKuliah::firstOrCreate(
            ['kode_matkul' => 'MK_SUBMISSION_TEST'],
            [
                'nama_matkul' => 'Praktikum Uji Submission',
                'sks' => 2,
                'kode_gabung' => 'MK_SUBMISSION_TEST',
                'id_dosen' => $dosen->id_user,
            ]
        );

        $tugasPost = ForumPostingan::create([
            'id_matkul' => $matkul->id_matkul,
            'id_author' => $dosen->id_user,
            'tipe_post' => 'tugas',
            'judul' => 'Tugas Praktikum 1',
            'isi' => 'Kumpulkan laporan praktikum Anda di sini.',
            'created_at' => now(),
        ]);

        $submission = PengumpulanTugas::create([
            'id_post' => $tugasPost->id_post,
            'id_mahasiswa' => $mhs->id_user,
            'file_path' => 'TEST_FILE.pdf',
            'catatan_mahasiswa' => 'Ini catatan awal mahasiswa.',
            'status_submit' => 'tepat_waktu',
            'submitted_at' => now(),
            'nilai' => 88.5,
            'catatan_asprak' => 'Kerja bagus, perhatikan kerapian penulisan bab 2.',
        ]);

        $this->actingAs($mhs);

        // 1. Periksa halaman forum menampilkan tugas, nilai, dan catatan asprak
        $response = $this->get(route('forum.index', $matkul->id_matkul));
        $response->assertStatus(200);
        $response->assertSee('Tugas Praktikum 1');
        $response->assertSee('TEST_FILE.pdf');
        $response->assertSee('Kerja bagus, perhatikan kerapian penulisan bab 2.');
        $response->assertSee('88.5');

        // 2. Mahasiswa mengedit tugas
        $updateResponse = $this->put(route('forum.tugas.update', $submission->id_pengumpulan), [
            'id_matkul' => $matkul->id_matkul,
            'catatan_mahasiswa' => 'Catatan setelah diperbarui.',
        ]);
        $updateResponse->assertStatus(302);
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('pengumpulan_tugas', [
            'id_pengumpulan' => $submission->id_pengumpulan,
            'catatan_mahasiswa' => 'Catatan setelah diperbarui.',
        ]);

        // 3. Mahasiswa menghapus tugas
        $deleteResponse = $this->delete(route('forum.tugas.delete', $submission->id_pengumpulan));
        $deleteResponse->assertStatus(302);
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('pengumpulan_tugas', [
            'id_pengumpulan' => $submission->id_pengumpulan,
        ]);
    }
}
