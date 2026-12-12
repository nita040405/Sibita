<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function kaprodi(): JsonResponse
    {
        return response()->json([
            'data' => [
                'jumlah_mahasiswa' => Mahasiswa::query()->count(),
                'jumlah_dosen' => Dosen::query()->count(),
                'pengajuan_masuk' => Pengajuan::query()->where('status', 'menunggu')->count(),
                'pengajuan_diproses' => Pengajuan::query()->whereIn('status', ['disetujui', 'ditolak'])->count(),
                'pengajuan_disetujui' => Pengajuan::query()->where('status', 'disetujui')->count(),
                'pengajuan_ditolak' => Pengajuan::query()->where('status', 'ditolak')->count(),
                'pembimbing_aktif' => Pembimbing::query()->where('status', 'aktif')->count(),
            ],
        ]);
    }
}
