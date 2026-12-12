<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Services\DosenQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DosenController extends Controller
{
    public function index(DosenQuotaService $quota): JsonResponse
    {
        $lecturers = Dosen::query()->orderBy('nama')->get();
        $counts = $quota->overviewForDosen($lecturers->modelKeys());

        return response()->json([
            'data' => $lecturers->map(fn (Dosen $dosen) => $this->dosenData($dosen, $counts[$dosen->id])),
        ]);
    }

    public function forMahasiswa(DosenQuotaService $quota): JsonResponse
    {
        $lecturers = Dosen::query()->where('status', 'aktif')->orderBy('nama')->get();
        $counts = $quota->overviewForDosen($lecturers->modelKeys());

        return response()->json([
            'data' => $lecturers->map(fn (Dosen $dosen) => $this->dosenDataForMahasiswa($dosen, $counts[$dosen->id])),
        ]);
    }

    /**
     * Project only student-authorized lecturer fields; management counts remain Kaprodi-only.
     *
     * @param array{jumlah_aktif:int, jumlah_menunggu:int, jumlah_terpakai:int} $counts
     * @return array<string, int|string|bool|null>
     */
    private function dosenDataForMahasiswa(Dosen $dosen, array $counts): array
    {
        $data = $this->dosenData($dosen, $counts);

        return [
            'id' => $data['id'],
            'nidn' => $data['nidn'],
            'nama' => $data['nama'],
            'email' => $data['email'],
            'bidang_keahlian' => $data['bidang_keahlian'],
            'status' => $data['status'],
            'kuota_maksimal' => $data['kuota_maksimal'],
            'jumlah_terpakai' => $data['jumlah_terpakai'],
            'sisa_kuota' => $data['sisa_kuota'],
            'can_be_selected' => $data['can_be_selected'],
        ];
    }

    public function quota(Dosen $dosen, DosenQuotaService $quota): JsonResponse
    {
        $data = $this->dosenData($dosen, $quota->overviewForDosen([$dosen->id])[$dosen->id]);

        return response()->json([
            'data' => [
                'id' => $data['id'],
                'kuota_maksimal' => $data['kuota_maksimal'],
                'jumlah_aktif' => $data['jumlah_aktif'],
                'jumlah_menunggu' => $data['jumlah_menunggu'],
                'jumlah_terpakai' => $data['jumlah_terpakai'],
                'sisa_kuota' => $data['sisa_kuota'],
                'status_dosen' => $data['status'],
                'can_be_selected' => $data['can_be_selected'],
            ],
        ]);
    }

    public function store(Request $request, DosenQuotaService $quota): JsonResponse
    {
        $validated = $request->validate([
            'nidn' => ['required', 'string', 'max:255', 'unique:dosen,nidn'],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:dosen,email'],
            'bidang_keahlian' => ['required', 'string', 'max:255'],
            'status' => ['sometimes', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $dosen = Dosen::query()->create($validated + ['status' => 'aktif']);

        return response()->json([
            'message' => 'Data dosen berhasil ditambahkan.',
            'data' => $this->dosenData($dosen, $quota->overviewForDosen([$dosen->id])[$dosen->id]),
        ], 201);
    }

    public function update(Request $request, Dosen $dosen, DosenQuotaService $quota): JsonResponse
    {
        $validated = $request->validate([
            'nidn' => ['required', 'string', 'max:255', Rule::unique('dosen', 'nidn')->ignore($dosen->getKey())],
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('dosen', 'email')->ignore($dosen->getKey())],
            'bidang_keahlian' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $dosen->update($validated);

        return response()->json([
            'message' => 'Data dosen berhasil diperbarui.',
            'data' => $this->dosenData($dosen->fresh(), $quota->overviewForDosen([$dosen->id])[$dosen->id]),
        ]);
    }

    public function destroy(Dosen $dosen, DosenQuotaService $quota): JsonResponse
    {
        $dosen->update(['status' => 'nonaktif']);

        return response()->json([
            'message' => 'Data dosen berhasil dinonaktifkan. Riwayat penugasan tetap tersimpan.',
            'data' => $this->dosenData($dosen->fresh(), $quota->overviewForDosen([$dosen->id])[$dosen->id]),
        ]);
    }

    /**
     * @param array{jumlah_aktif:int, jumlah_menunggu:int, jumlah_terpakai:int} $counts
     * @return array<string, int|string|bool|null>
     */
    private function dosenData(Dosen $dosen, array $counts): array
    {
        $used = $counts['jumlah_terpakai'];

        return [
            'id' => $dosen->id,
            'nidn' => $dosen->nidn,
            'nama' => $dosen->nama,
            'email' => $dosen->email,
            'bidang_keahlian' => $dosen->bidang_keahlian,
            'status' => $dosen->status,
            'kuota_maksimal' => DosenQuotaService::MAX_MAHASISWA_AKTIF,
            'jumlah_aktif' => $counts['jumlah_aktif'],
            'jumlah_menunggu' => $counts['jumlah_menunggu'],
            'jumlah_terpakai' => $used,
            'sisa_kuota' => max(0, DosenQuotaService::MAX_MAHASISWA_AKTIF - $used),
            'can_be_selected' => $dosen->status === 'aktif' && $used < DosenQuotaService::MAX_MAHASISWA_AKTIF,
        ];
    }
}
