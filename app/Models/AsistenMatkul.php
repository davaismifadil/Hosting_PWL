<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AsistenMatkul extends Model
{
    protected $table = 'asisten_matkul';

    protected $primaryKey = 'id_asisten_matkul';

    public $timestamps = false;

    protected $fillable = [
        'id_matkul',
        'id_asisten',
        'status',
        'requested_at',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
    ];

    public function mataKuliah()
    {
        return $this->belongsTo(MataKuliah::class, 'id_matkul', 'id_matkul');
    }

    public function asisten()
    {
        return $this->belongsTo(User::class, 'id_asisten', 'id_user');
    }
}
