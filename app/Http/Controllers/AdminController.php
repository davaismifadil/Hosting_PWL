<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    /**
     * Halaman Kelola Pengguna (Dosen & Asprak): sinkron langsung dengan tabel users & asisten_matkul.
     */
    public function index(Request $request): View
    {
        // Hanya mengambil Dosen & Asprak dari DB (bukan super_admin atau mahasiswa murni).
        // Ganti ke User::where('role', '!=', 'super_admin') jika ingin menampilkan semua user non-admin.
        $baseQuery = User::hanyaDosenDanAsprak();

        $query = clone $baseQuery;

        // Pencarian nama, username/NPM/NIP, atau prodi
        if ($request->filled('q')) {
            $kata = strtolower(trim($request->string('q')->toString()));
            $query->where(function ($w) use ($kata) {
                $w->whereRaw('LOWER(nama_lengkap) LIKE ?', ["%{$kata}%"])
                    ->orWhereRaw('LOWER(username) LIKE ?', ["%{$kata}%"])
                    ->orWhereRaw("LOWER(COALESCE(prodi, '')) LIKE ?", ["%{$kata}%"]);
            });
        }

        // Filter peran
        $peran = $request->input('peran');
        if ($peran === 'dosen') {
            $query->where('role', 'dosen');
        } elseif ($peran === 'asisten_dosen') {
            $query->where(function ($w) {
                $w->where('role', 'like', '%asisten_dosen%')
                    ->orWhereHas('kelasAsdos');
            });
        } elseif ($peran === 'mahasiswa') {
            $query->where('role', 'like', '%mahasiswa%');
        }

        // Filter status akun (konsisten dengan User::isAktif() bahwa NULL dianggap aktif)
        $status = $request->input('status');
        if ($status === 'aktif') {
            $query->where(function ($w) {
                $w->where('is_active', true)->orWhereNull('is_active');
            });
        } elseif ($status === 'nonaktif') {
            $query->where('is_active', false);
        }

        // Urutkan sesuai id_user agar baris sinkron 1:1 dengan tabel users di database
        $users = $query->withCount('kelasAsdos')
            ->orderBy('id_user', 'asc')
            ->paginate(20)
            ->withQueryString();

        // Hitung statistik akun dari scope user yang sama
        $total = (clone $baseQuery)->count();
        $aktif = (clone $baseQuery)->where(function ($w) {
            $w->where('is_active', true)->orWhereNull('is_active');
        })->count();
        $nonaktif = $total - $aktif;

        $totalMatkul = MataKuliah::count();
        $matkulNonaktif = MataKuliah::kadaluarsa()->count();

        return view('admin.dashboard', [
            'title' => 'Kelola Pengguna - SISPRAK',
            'users' => $users,
            'total' => $total,
            'aktif' => $aktif,
            'nonaktif' => $nonaktif,
            'totalMatkul' => $totalMatkul,
            'matkulNonaktif' => $matkulNonaktif,
        ]);
    }

    /**
     * Halaman Monitoring Daftar Mata Kuliah: pantau kelas aktif (<= 7 bulan) & nonaktif (> 7 bulan).
     */
    public function matkul(Request $request): View
    {
        $matkulQuery = MataKuliah::with(['dosen'])
            ->withCount([
                'peserta as total_praktikan',
                'asistenMatkul as total_asdos' => fn ($q) => $q->where('status', 'approved'),
            ]);

        if ($request->filled('q_matkul')) {
            $kataMatkul = strtolower(trim($request->string('q_matkul')->toString()));
            $matkulQuery->where(function ($w) use ($kataMatkul) {
                $w->whereRaw('LOWER(kode_matkul) LIKE ?', ["%{$kataMatkul}%"])
                    ->orWhereRaw('LOWER(nama_matkul) LIKE ?', ["%{$kataMatkul}%"])
                    ->orWhereRaw('LOWER(kode_gabung) LIKE ?', ["%{$kataMatkul}%"])
                    ->orWhereHas('dosen', function ($d) use ($kataMatkul) {
                        $d->whereRaw('LOWER(nama_lengkap) LIKE ?', ["%{$kataMatkul}%"])
                            ->orWhereRaw('LOWER(username) LIKE ?', ["%{$kataMatkul}%"]);
                    });
            });
        }

        $statusMatkul = $request->input('status_matkul');
        if ($statusMatkul === 'aktif') {
            $matkulQuery->aktif();
        } elseif ($statusMatkul === 'nonaktif') {
            $matkulQuery->kadaluarsa();
        }

        $matkuls = $matkulQuery->orderBy('id_matkul', 'asc')
            ->paginate(15)
            ->withQueryString();

        $totalMatkul = MataKuliah::count();
        $matkulAktif = MataKuliah::aktif()->count();
        $matkulNonaktif = $totalMatkul - $matkulAktif;
        $totalUserDikelola = User::hanyaDosenDanAsprak()->count();

        return view('admin.matkul', [
            'title' => 'Monitoring Mata Kuliah - SISPRAK',
            'matkuls' => $matkuls,
            'totalMatkul' => $totalMatkul,
            'matkulAktif' => $matkulAktif,
            'matkulNonaktif' => $matkulNonaktif,
            'totalUserDikelola' => $totalUserDikelola,
        ]);
    }

    /**
     * Mengaktifkan atau menonaktifkan akun Dosen / Asprak (membalik nilai is_active di DB).
     */
    public function toggleAktif(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ((int) $user->id_user === (int) Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun Super Admin tidak dapat dinonaktifkan.');
        }

        if (! $user->isDosenAtauAsprak()) {
            return back()->with('error', 'Super Admin hanya dapat mengaktifkan atau menonaktifkan akun Dosen dan Asprak.');
        }

        $user->is_active = ! $user->isAktif();
        $user->save();

        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->nama_lengkap} berhasil {$status}.");
    }

    /**
     * Menghapus kelas mata kuliah yang dibuat oleh dosen beserta lampiran berkas terkait.
     */
    public function deleteMatkul(int $id): RedirectResponse
    {
        $matkul = MataKuliah::with(['postingan.pengumpulan'])->findOrFail($id);
        $namaMatkul = $matkul->nama_matkul;
        $kodeMatkul = $matkul->kode_matkul;

        $filePaths = [];
        foreach ($matkul->postingan as $post) {
            if ($post->file_lampiran) {
                $filePaths[] = public_path('uploads/modul/'.$post->file_lampiran);
            }
            foreach ($post->pengumpulan as $sub) {
                if ($sub->file_path) {
                    $filePaths[] = public_path('uploads/tugas/'.$sub->file_path);
                }
            }
        }

        DB::transaction(function () use ($matkul) {
            $matkul->delete();
        });

        foreach ($filePaths as $path) {
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        return redirect()->route('admin.matkul')
            ->with('success', "Kelas '{$namaMatkul}' ({$kodeMatkul}) berhasil dihapus.");
    }
}
