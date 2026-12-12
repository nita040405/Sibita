<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Pengajuan;
use App\Services\DosenQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PengajuanController extends Controller
{

    public function forMahasiswa(Request $request): JsonResponse
    {
        $mahasiswa = $this->currentStudent($request);
        $pengajuan = Pengajuan::query()
            ->where('mahasiswa_id', $mahasiswa->getKey())
            ->with(['dosenPilihan', 'pembimbing.dosen'])
            ->latest()
            ->get();

        return response()->json(['data' => $pengajuan]);
    }

    public function storeForMahasiswa(Request $request, DosenQuotaService $quota): JsonResponse
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:255'],
            'deskripsi' => ['required', 'string', 'min:10', 'max:10000'],
            'dosen_pilihan_id' => ['required', 'integer', 'exists:dosen,id'],
        ]);
        $mahasiswaId = $this->currentStudent($request)->getKey();

        $pengajuan = DB::transaction(function () use ($validated, $mahasiswaId, $quota): Pengajuan {
            $dosen = Dosen::query()->lockForUpdate()->findOrFail($validated['dosen_pilihan_id']);
            if ($dosen->status !== 'aktif') {
                abort(409, 'Data dosen tersebut berstatus nonaktif sehingga tidak dapat dipilih.');
            }

            $mahasiswa = Mahasiswa::query()->lockForUpdate()->findOrFail($mahasiswaId);

            if (Pengajuan::query()->where('mahasiswa_id', $mahasiswa->getKey())->where('status', 'menunggu')->exists()) {
                abort(409, 'Anda memiliki pengajuan yang masih menunggu keputusan akademik.');
            }

            if (Pembimbing::query()->where('mahasiswa_id', $mahasiswa->getKey())->where('status', 'aktif')->exists()) {
                abort(409, 'Anda telah memiliki dosen pembimbing aktif.');
            }

            if ($quota->countActiveStudents($dosen->getKey()) >= DosenQuotaService::MAX_MAHASISWA_AKTIF) {
                abort(409, 'Kuota dosen pembimbing sudah penuh. Silakan pilih dosen lain.');
            }

            return Pengajuan::query()->create([
                'mahasiswa_id' => $mahasiswa->getKey(),
                'judul' => $validated['judul'],
                'deskripsi' => $validated['deskripsi'],
                'dosen_pilihan_id' => $dosen->getKey(),
                'status' => 'menunggu',
            ]);
        }, 3);

        return response()->json([
            'message' => 'Pengajuan berhasil dikirim. Kuota baru terpakai setelah Kaprodi menyetujui dan menetapkan pembimbing aktif.',
            'data' => $pengajuan->load(['dosenPilihan', 'pembimbing.dosen']),
        ], 201);
    }

    public function showForMahasiswa(Request $request, Pengajuan $pengajuan): JsonResponse
    {
        $mahasiswa = $this->currentStudent($request);
        abort_unless($pengajuan->mahasiswa_id === $mahasiswa->getKey(), 404, 'Pengajuan tidak ditemukan.');

        return response()->json([
            'data' => $pengajuan->load(['dosenPilihan', 'pembimbing.dosen']),
        ]);
    }

    public function indexForKaprodi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(['menunggu', 'disetujui', 'ditolak', 'dibatalkan'])],
        ]);
        $query = Pengajuan::query()
            ->with(['mahasiswa.user', 'dosenPilihan', 'pembimbing.dosen', 'pemutus'])
            ->latest();

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function showForKaprodi(Pengajuan $pengajuan): JsonResponse
    {
        return response()->json([
            'data' => $pengajuan->load(['mahasiswa.user', 'dosenPilihan', 'pembimbing.dosen', 'pemutus']),
        ]);
    }

    public function approve(Request $request, Pengajuan $pengajuan, DosenQuotaService $quota): JsonResponse
    {
        $validated = $request->validate([
            'dosen_id' => ['required', 'integer', 'exists:dosen,id'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
        $kaprodiId = $request->user()->getKey();
        $lecturerIds = collect([$pengajuan->dosen_pilihan_id, $validated['dosen_id']])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values();

        [$approved, $autoRejectedCount] = DB::transaction(function () use ($pengajuan, $validated, $kaprodiId, $quota, $lecturerIds): array {
            $lockedLecturers = Dosen::query()
                ->whereIn('id', $lecturerIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $dosen = $lockedLecturers->get((int) $validated['dosen_id']);
            abort_if($dosen === null, 404, 'Data dosen tidak ditemukan.');
            if ($dosen->status !== 'aktif') {
                abort(409, 'Dosen yang dipilih berstatus nonaktif.');
            }

            $lockedSubmission = Pengajuan::query()->lockForUpdate()->findOrFail($pengajuan->getKey());
            if ($lockedSubmission->status !== 'menunggu') {
                if (
                    $lockedSubmission->status === 'ditolak'
                    && $lockedSubmission->alasan_penolakan === DosenQuotaService::FULL_QUOTA_REJECTION_REASON
                ) {
                    abort(409, DosenQuotaService::FULL_QUOTA_REJECTION_REASON);
                }
                abort(409, 'Pengajuan ini telah diproses.');
            }
            if (! $lockedLecturers->has((int) $lockedSubmission->dosen_pilihan_id)) {
                abort(409, 'Dosen yang diusulkan berubah saat persetujuan diproses. Silakan muat ulang data.');
            }

            $mahasiswa = Mahasiswa::query()->lockForUpdate()->findOrFail($lockedSubmission->mahasiswa_id);
            if (Pembimbing::query()->where('mahasiswa_id', $mahasiswa->getKey())->where('status', 'aktif')->exists()) {
                abort(409, 'Mahasiswa sudah memiliki dosen pembimbing aktif.');
            }

            if ($quota->countActiveStudents($dosen->getKey()) >= DosenQuotaService::MAX_MAHASISWA_AKTIF) {
                abort(409, 'Kuota dosen pembimbing sudah penuh. Persetujuan pengajuan tidak dapat diproses.');
            }

            Pembimbing::query()->create([
                'pengajuan_id' => $lockedSubmission->getKey(),
                'mahasiswa_id' => $mahasiswa->getKey(),
                'dosen_id' => $dosen->getKey(),
                'status' => 'aktif',
                'tanggal_penetapan' => now()->toDateString(),
            ]);

            $lockedSubmission->update([
                'status' => 'disetujui',
                'alasan_penolakan' => null,
                'catatan_kaprodi' => $validated['catatan'] ?? null,
                'diputuskan_oleh' => $kaprodiId,
                'diputuskan_pada' => now(),
            ]);

            $autoRejectedCount = $quota->rejectPendingProposalsAtCapacity($dosen->getKey(), $kaprodiId);

            return [$lockedSubmission->fresh(), $autoRejectedCount];
        }, 3);

        $message = $autoRejectedCount > 0
            ? "Persetujuan pengajuan telah dicatat. {$autoRejectedCount} pengajuan lain ditolak karena kuota dosen telah penuh."
            : 'Persetujuan pengajuan telah dicatat dan dosen pembimbing aktif ditetapkan.';

        return response()->json([
            'message' => $message,
            'data' => $approved->load(['mahasiswa.user', 'dosenPilihan', 'pembimbing.dosen', 'pemutus']),
        ]);
    }

    public function reject(Request $request, Pengajuan $pengajuan): JsonResponse
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $kaprodiId = $request->user()->getKey();
        $proposedDosenId = (int) $pengajuan->dosen_pilihan_id;

        $rejected = DB::transaction(function () use ($pengajuan, $validated, $kaprodiId, $proposedDosenId): Pengajuan {
            Dosen::query()->lockForUpdate()->findOrFail($proposedDosenId);
            $lockedSubmission = Pengajuan::query()->lockForUpdate()->findOrFail($pengajuan->getKey());
            if ($lockedSubmission->status !== 'menunggu') {
                abort(409, 'Pengajuan ini telah diproses.');
            }
            if ((int) $lockedSubmission->dosen_pilihan_id !== $proposedDosenId) {
                abort(409, 'Dosen yang diusulkan berubah saat penolakan diproses. Silakan muat ulang data.');
            }

            Mahasiswa::query()->lockForUpdate()->findOrFail($lockedSubmission->mahasiswa_id);

            $lockedSubmission->update([
                'status' => 'ditolak',
                'alasan_penolakan' => $validated['alasan_penolakan'],
                'diputuskan_oleh' => $kaprodiId,
                'diputuskan_pada' => now(),
            ]);

            return $lockedSubmission->fresh();
        }, 3);

        return response()->json([
            'message' => 'Keputusan penolakan telah dicatat beserta alasannya.',
            'data' => $rejected->load(['mahasiswa.user', 'dosenPilihan', 'pembimbing.dosen', 'pemutus']),
        ]);
    }

    public function cancelActiveAssignment(Pembimbing $pembimbing): JsonResponse
    {
        $dosenId = (int) $pembimbing->dosen_id;
        $submissionId = (int) $pembimbing->pengajuan_id;
        $cancelled = DB::transaction(function () use ($pembimbing, $dosenId, $submissionId): Pembimbing {
            Dosen::query()->lockForUpdate()->findOrFail($dosenId);
            $submission = Pengajuan::query()->lockForUpdate()->findOrFail($submissionId);
            Mahasiswa::query()->lockForUpdate()->findOrFail($submission->mahasiswa_id);
            $lockedAssignment = Pembimbing::query()->lockForUpdate()->findOrFail($pembimbing->getKey());

            abort_if(
                (int) $lockedAssignment->dosen_id !== $dosenId
                    || (int) $lockedAssignment->pengajuan_id !== $submissionId
                    || (int) $lockedAssignment->mahasiswa_id !== (int) $submission->mahasiswa_id,
                409,
                'Relasi penugasan berubah saat pembatalan diproses. Silakan muat ulang data.',
            );
            abort_if($lockedAssignment->status !== 'aktif', 409, 'Penugasan ini tidak lagi berstatus aktif.');

            $lockedAssignment->update([
                'status' => 'selesai',
                'tanggal_selesai' => now()->toDateString(),
            ]);

            return $lockedAssignment->fresh(['mahasiswa', 'dosen', 'pengajuan']);
        }, 3);

        return response()->json([
            'message' => 'Penugasan dibatalkan secara resmi dan kuota dosen telah dikembalikan.',
            'data' => $cancelled,
        ]);
    }

    private function currentStudent(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()?->mahasiswa;
        abort_if($mahasiswa === null, 404, 'Profil mahasiswa tidak ditemukan.');

        return $mahasiswa;
    }
}
