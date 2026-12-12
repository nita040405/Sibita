<?php

namespace App\Services;

use App\Models\Pengajuan;
use Illuminate\Support\Facades\DB;

class DosenQuotaService
{
    public const MAX_MAHASISWA_AKTIF = 5;
    public const FULL_QUOTA_REJECTION_REASON = 'Kuota dosen telah penuh';

    /**
     * Build a snapshot with active assignments counted as quota usage and
     * pending submissions reported separately.
     *
     * @param  array<int, int>  $dosenIds
     * @return array<int, array{jumlah_aktif:int, jumlah_menunggu:int, jumlah_terpakai:int}>
     */
    public function overviewForDosen(array $dosenIds): array
    {
        if ($dosenIds === []) {
            return [];
        }

        $activeCounts = DB::table('pembimbing')
            ->where('status', 'aktif')
            ->whereIn('dosen_id', $dosenIds)
            ->select('dosen_id')
            ->selectRaw('COUNT(DISTINCT mahasiswa_id) as aggregate')
            ->groupBy('dosen_id')
            ->pluck('aggregate', 'dosen_id');

        $pendingCounts = DB::table('pengajuan')
            ->where('status', 'menunggu')
            ->whereIn('dosen_pilihan_id', $dosenIds)
            ->select('dosen_pilihan_id as dosen_id')
            ->selectRaw('COUNT(DISTINCT mahasiswa_id) as aggregate')
            ->groupBy('dosen_pilihan_id')
            ->pluck('aggregate', 'dosen_id');

        $overview = [];
        foreach ($dosenIds as $id) {
            $overview[$id] = [
                'jumlah_aktif' => (int) ($activeCounts[$id] ?? 0),
                'jumlah_menunggu' => (int) ($pendingCounts[$id] ?? 0),
                'jumlah_terpakai' => (int) ($activeCounts[$id] ?? 0),
            ];
        }

        return $overview;
    }

    /**
     * Must be called inside a transaction after locking the lecturer row.
     * Locking reads bypass an older REPEATABLE READ snapshot and serialize
     * approval capacity checks through the lecturer row lock.
     */
    public function countActiveStudents(int $dosenId): int
    {
        return DB::table('pembimbing')
            ->where('dosen_id', $dosenId)
            ->where('status', 'aktif')
            ->lockForUpdate()
            ->pluck('mahasiswa_id')
            ->unique()
            ->count();
    }

    /**
     * Reject remaining proposals only after the lecturer row has been locked
     * and an approval transaction has filled the last active slot.
     */
    public function rejectPendingProposalsAtCapacity(int $dosenId, int $kaprodiId): int
    {
        if ($this->countActiveStudents($dosenId) < self::MAX_MAHASISWA_AKTIF) {
            return 0;
        }

        $pendingSubmissions = Pengajuan::query()
            ->where('dosen_pilihan_id', $dosenId)
            ->where('status', 'menunggu')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $decidedAt = now();
        foreach ($pendingSubmissions as $submission) {
            $submission->update([
                'status' => 'ditolak',
                'alasan_penolakan' => self::FULL_QUOTA_REJECTION_REASON,
                'diputuskan_oleh' => $kaprodiId,
                'diputuskan_pada' => $decidedAt,
            ]);
        }

        return $pendingSubmissions->count();
    }
}
