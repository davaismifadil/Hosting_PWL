<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MataKuliah extends Model
{
    public const ACTIVE_MONTHS = 7;

    protected $table = 'mata_kuliah';

    protected $primaryKey = 'id_matkul';

    public $timestamps = false;

    protected $fillable = [
        'kode_matkul',
        'nama_matkul',
        'sks',
        'kode_gabung',
        'id_dosen',
        'deskripsi',
        'created_at',
    ];

    protected $casts = [
        'sks' => 'integer',
        'created_at' => 'datetime',
    ];

    /**
     * Menghitung tanggal berakhir masa aktif kelas (7 bulan sejak dibuat).
     */
    public function getExpiresAt(): Carbon
    {
        $createdAt = $this->created_at ?? now();

        return $createdAt->copy()->addMonthsNoOverflow(self::ACTIVE_MONTHS);
    }

    /**
     * Memeriksa apakah kelas sudah melewati batas aktif 7 bulan.
     */
    public function isKadaluarsa(): bool
    {
        if (! $this->created_at) {
            return false;
        }

        return now()->greaterThan($this->getExpiresAt());
    }

    /**
     * Memeriksa apakah kelas masih dalam masa aktif 7 bulan.
     */
    public function isAktif(): bool
    {
        return ! $this->isKadaluarsa();
    }

    /**
     * Menghitung selisih hari terhadap tanggal berakhir masa aktif.
     */
    public function getSisaHariAktif(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->getExpiresAt()->copy()->startOfDay(), false);
    }

    /**
     * Scope query untuk mata kuliah yang masih aktif (<= 7 bulan).
     */
    public function scopeAktif(Builder $query): Builder
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            return $query->whereRaw("(created_at + INTERVAL '7 months') >= ?", [now()]);
        }

        return $query->where('created_at', '>=', now()->subMonthsNoOverflow(self::ACTIVE_MONTHS));
    }

    /**
     * Scope query untuk mata kuliah yang sudah melebihi 7 bulan (nonaktif).
     */
    public function scopeKadaluarsa(Builder $query): Builder
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            return $query->whereRaw("(created_at + INTERVAL '7 months') < ?", [now()]);
        }

        return $query->where('created_at', '<', now()->subMonthsNoOverflow(self::ACTIVE_MONTHS));
    }

    public function dosen()
    {
        return $this->belongsTo(User::class, 'id_dosen', 'id_user');
    }

    public function asistenMatkul()
    {
        return $this->hasMany(AsistenMatkul::class, 'id_matkul', 'id_matkul');
    }

    public function asistenApproved()
    {
        return $this->belongsToMany(User::class, 'asisten_matkul', 'id_matkul', 'id_asisten')
            ->wherePivot('status', 'approved')
            ->withPivot('id_asisten_matkul', 'status', 'requested_at');
    }

    public function peserta()
    {
        return $this->belongsToMany(User::class, 'peserta_praktikum', 'id_matkul', 'id_mahasiswa')
            ->withPivot('id_peserta', 'joined_at');
    }

    public function persentase()
    {
        return $this->hasOne(PersentaseMatkul::class, 'id_matkul', 'id_matkul');
    }

    public function postingan()
    {
        return $this->hasMany(ForumPostingan::class, 'id_matkul', 'id_matkul')->orderBy('created_at', 'desc');
    }

    public function supervisi()
    {
        return $this->hasMany(SupervisiDosen::class, 'id_matkul', 'id_matkul')->orderBy('created_at', 'desc');
    }

    public function logAktivitas()
    {
        return $this->hasMany(LogAktivitasAsdos::class, 'id_matkul', 'id_matkul')->orderBy('created_at', 'desc');
    }

    public function nilaiAkhir()
    {
        return $this->hasMany(NilaiAkhirMahasiswa::class, 'id_matkul', 'id_matkul');
    }
}
