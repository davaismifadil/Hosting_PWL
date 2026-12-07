<?php

namespace App\Http\Controllers;

use App\Models\MataKuliah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Menolak akses atau aksi apabila mata kuliah sudah melewati masa aktif 7 bulan.
     */
    protected function rejectIfMatkulExpired(?MataKuliah $matkul, ?string $redirectRoute = null): ?RedirectResponse
    {
        if (! $matkul || ! $matkul->isKadaluarsa()) {
            return null;
        }

        $targetRoute = $redirectRoute ?? Auth::user()?->getDashboardRoute() ?? 'login';
        $expiredDate = $matkul->getExpiresAt()->format('d M Y');

        return redirect()->route($targetRoute)->with(
            'error',
            "Kelas '{$matkul->nama_matkul}' sudah melewati masa aktif 7 bulan (berakhir {$expiredDate}) dan otomatis dinonaktifkan."
        );
    }
}
