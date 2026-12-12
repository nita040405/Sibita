<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pengajuan extends Model
{
    protected $table = 'pengajuan';

    protected $fillable = [
        'mahasiswa_id',
        'judul',
        'deskripsi',
        'dosen_pilihan_id',
        'status',
        'alasan_penolakan',
        'catatan_kaprodi',
        'diputuskan_oleh',
        'diputuskan_pada',
    ];

    protected function casts(): array
    {
        return [
            'diputuskan_pada' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function dosenPilihan(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pilihan_id');
    }

    public function pembimbing(): HasOne
    {
        return $this->hasOne(Pembimbing::class, 'pengajuan_id');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}
