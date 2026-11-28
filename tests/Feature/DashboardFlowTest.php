<?php

namespace Tests\Feature;

use App\Models\MataKuliah;
use App\Models\User;
use Tests\TestCase;

class DashboardFlowTest extends TestCase
{
    public function test_dosen_dashboard_and_monitoring_render(): void
    {
        $dosen = User::where('role', 'dosen')->first();
        $this->actingAs($dosen);

        $response = $this->get(route('dosen.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang');

        $matkul = MataKuliah::where('id_dosen', $dosen->id_user)->first();
        if ($matkul) {
            $respMonitoring = $this->get(route('dosen.monitoring', $matkul->id_matkul));
            $respMonitoring->assertStatus(200);
            $respMonitoring->assertSee($matkul->nama_matkul);
            $respMonitoring->assertSee('Asisten Dosen Terdaftar');
            $respMonitoring->assertSee('Bobot Penilaian Praktikum');
        }
    }

    public function test_asprak_dashboard_and_penilaian_render(): void
    {
        $asdos = User::where('role', 'asisten_dosen')->first();
        $this->actingAs($asdos);

        $response = $this->get(route('asprak.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang');

        $matkul = MataKuliah::whereHas('asistenMatkul', function ($q) use ($asdos) {
            $q->where('id_asisten', $asdos->id_user)->where('status', 'approved');
        })->first();

        if ($matkul) {
            $respPenilaian = $this->get(route('asprak.penilaian', $matkul->id_matkul));
            $respPenilaian->assertStatus(200);
            $respPenilaian->assertSee($matkul->nama_matkul);
            $respPenilaian->assertDontSee('Status Progres');
        }
    }

    public function test_mahasiswa_dashboard_and_nilai_render(): void
    {
        $mhs = User::where('role', 'mahasiswa')->first();
        $this->actingAs($mhs);

        $response = $this->get(route('mahasiswa.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Selamat Datang');

        $matkul = MataKuliah::whereHas('peserta', function ($q) use ($mhs) {
            $q->where('id_mahasiswa', $mhs->id_user);
        })->first();

        if ($matkul) {
            $respNilai = $this->get(route('mahasiswa.nilai', $matkul->id_matkul));
            $respNilai->assertStatus(200);
            $respNilai->assertSee('Transparansi Nilai');
        }
    }

    public function test_forum_index_renders_for_enrolled_user(): void
    {
        $mhs = User::where('role', 'mahasiswa')->first();
        $this->actingAs($mhs);

        $matkul = MataKuliah::first();
        if ($matkul) {
            $response = $this->get(route('forum.index', $matkul->id_matkul));
            $response->assertStatus(200);
            $response->assertSee($matkul->nama_matkul);
        }
    }
}
