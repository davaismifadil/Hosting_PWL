<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    protected $fillable = [
        'username',
        'password',
        'nama_lengkap',
        'prodi',
        'role',
        'is_active',
        'created_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Mengambil role dasar yang tersimpan di database.
     */
    public function getBaseRole(): string
    {
        $raw = $this->attributes['role'] ?? 'mahasiswa';
        if ($raw === 'super_admin') {
            return 'super_admin';
        }

        if ($raw === 'dosen') {
            return 'dosen';
        }

        if (str_contains($raw, 'mahasiswa')) {
            return 'mahasiswa';
        }

        if (str_contains($raw, 'asisten_dosen')) {
            return 'asisten_dosen';
        }

        return 'mahasiswa';
    }

    /**
     * Mengambil role aktif saat ini (memperhitungkan session active_role untuk non-dosen).
     */
    public function getActiveRole(): string
    {
        // Super admin dan dosen tidak bisa berganti peran.
        if (in_array($this->getBaseRole(), ['super_admin', 'dosen'], true)) {
            return $this->getBaseRole();
        }

        if (Auth::check() && Auth::id() === $this->id_user && session()->has('active_role')) {
            $activeRole = session('active_role');
            if (in_array($activeRole, ['mahasiswa', 'asisten_dosen'], true)) {
                return $activeRole;
            }
        }

        return $this->getBaseRole();
    }

    /**
     * Dynamic attribute accessor for $user->role.
     * Mengembalikan active_role untuk user yang sedang login agar kompatibel dengan seluruh controller & view.
     */
    public function getRoleAttribute($value): string
    {
        if (Auth::check() && Auth::id() === $this->id_user && session()->has('active_role')) {
            $activeRole = session('active_role');
            if (! in_array($value, ['dosen', 'super_admin'], true) && in_array($activeRole, ['mahasiswa', 'asisten_dosen'], true)) {
                return $activeRole;
            }
        }

        if ($value === 'super_admin') {
            return 'super_admin';
        }

        if ($value === 'dosen') {
            return 'dosen';
        }

        if (str_contains((string) $value, 'mahasiswa')) {
            return 'mahasiswa';
        }

        if (str_contains((string) $value, 'asisten_dosen')) {
            return 'asisten_dosen';
        }

        return $value ?? 'mahasiswa';
    }

    /**
     * Mengambil nilai mentah kolom role langsung dari database.
     */
    public function getRawRole(): string
    {
        return $this->attributes['role'] ?? 'mahasiswa';
    }

    /**
     * Mengecek apakah user memiliki catatan asisten di tabel asisten_matkul
     * tanpa memicu N+1 query jika withCount('kelasAsdos') sudah dimuat.
     */
    public function hasAsdosRecord(): bool
    {
        if (array_key_exists('kelas_asdos_count', $this->attributes)) {
            return (int) $this->attributes['kelas_asdos_count'] > 0;
        }

        if ($this->relationLoaded('kelasAsdos')) {
            return $this->kelasAsdos->isNotEmpty();
        }

        return $this->kelasAsdos()->exists();
    }

    /**
     * Mengecek apakah akun ini termasuk Dosen atau Asprak (sinkron dengan users & asisten_matkul).
     */
    public function isDosenAtauAsprak(): bool
    {
        $raw = $this->getRawRole();
        if ($raw === 'super_admin') {
            return false;
        }

        return $raw === 'dosen'
            || str_contains($raw, 'asisten_dosen')
            || $this->hasAsdosRecord();
    }

    /**
     * Scope query untuk mengambil akun Dosen & Asprak langsung dari database.
     */
    public function scopeHanyaDosenDanAsprak(Builder $query): Builder
    {
        return $query->where('role', '!=', 'super_admin')
            ->where(function (Builder $q) {
                $q->where('role', 'dosen')
                    ->orWhere('role', 'like', '%asisten_dosen%')
                    ->orWhereHas('kelasAsdos');
            });
    }

    /**
     * Mengambil daftar peran dalam bentuk array PHP (sinkron dengan kolom role DB & asisten_matkul).
     */
    public function getRolesList(): array
    {
        $raw = $this->getRawRole();
        if ($raw === 'super_admin') {
            return ['super_admin'];
        }

        if ($raw === 'dosen') {
            return ['dosen'];
        }

        $roles = [];
        if (str_contains($raw, 'mahasiswa')) {
            $roles[] = 'mahasiswa';
        }

        if (str_contains($raw, 'asisten_dosen') || $this->hasAsdosRecord()) {
            $roles[] = 'asisten_dosen';
        }

        return $roles !== [] ? $roles : ['mahasiswa'];
    }

    /**
     * Memeriksa apakah user dapat menggunakan fitur switch role (hanya mahasiswa dan asisten dosen).
     */
    public function canSwitchRole(): bool
    {
        return ! in_array($this->getBaseRole(), ['super_admin', 'dosen'], true);
    }

    /**
     * Memeriksa apakah user benar-benar memiliki status ganda di data akademik
     * (terdaftar sebagai asisten di asisten_matkul dan sebagai mahasiswa praktikan di peserta_praktikum,
     * atau memiliki role ganda '(mahasiswa, asisten_dosen)' di database).
     */
    public function hasDualRole(): bool
    {
        if (! $this->canSwitchRole()) {
            return false;
        }

        $raw = $this->getRawRole();
        if (str_contains($raw, 'mahasiswa') && str_contains($raw, 'asisten_dosen')) {
            return true;
        }

        $hasAsdosRecord = $this->kelasAsdos()->exists() || $this->getBaseRole() === 'asisten_dosen';
        $hasMhsRecord = $this->kelasPraktikan()->exists() || $this->getBaseRole() === 'mahasiswa';

        return $hasAsdosRecord && $hasMhsRecord;
    }

    public function isAktif(): bool
    {
        return $this->is_active !== false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->getBaseRole() === 'super_admin';
    }

    public function isDosen(): bool
    {
        return $this->getActiveRole() === 'dosen';
    }

    public function isAsdos(): bool
    {
        return $this->getActiveRole() === 'asisten_dosen';
    }

    public function isMahasiswa(): bool
    {
        return $this->getActiveRole() === 'mahasiswa';
    }

    public function getDashboardRoute(): string
    {
        return match ($this->getActiveRole()) {
            'super_admin' => 'admin.dashboard',
            'dosen' => 'dosen.dashboard',
            'asisten_dosen' => 'asprak.dashboard',
            'mahasiswa' => 'mahasiswa.dashboard',
            default => 'login',
        };
    }

    public function mataKuliahDosen()
    {
        return $this->hasMany(MataKuliah::class, 'id_dosen', 'id_user');
    }

    public function kelasAsdos()
    {
        return $this->belongsToMany(MataKuliah::class, 'asisten_matkul', 'id_asisten', 'id_matkul')
            ->withPivot('id_asisten_matkul', 'status', 'requested_at');
    }

    public function kelasPraktikan()
    {
        return $this->belongsToMany(MataKuliah::class, 'peserta_praktikum', 'id_mahasiswa', 'id_matkul')
            ->withPivot('id_peserta', 'joined_at');
    }
}
