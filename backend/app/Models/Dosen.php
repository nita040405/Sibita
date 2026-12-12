<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dosen extends Model
{
    protected $table = 'dosen';

    protected $fillable = [
        'nidn',
        'nama',
        'email',
        'bidang_keahlian',
        'status',
    ];

    public function pengajuanPilihan(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'dosen_pilihan_id');
    }

    public function pembimbing(): HasMany
    {
        return $this->hasMany(Pembimbing::class, 'dosen_id');
    }
}
