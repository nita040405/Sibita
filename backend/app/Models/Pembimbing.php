<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembimbing extends Model
{
    protected $table = 'pembimbing';

    protected $fillable = [
        'pengajuan_id',
        'mahasiswa_id',
        'dosen_id',
        'status',
        'tanggal_penetapan',
        'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penetapan' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }
}
