<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    public function profile(Request $request): JsonResponse
    {
        $mahasiswa = $this->currentStudent($request);

        return response()->json(['data' => $this->profileData($mahasiswa)]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $mahasiswa = $this->currentStudent($request);
        $user = $request->user();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'program_studi' => ['required', 'string', 'max:255'],
            'angkatan' => ['sometimes', 'required', 'integer', 'between:1901,2155'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
        ]);

        DB::transaction(function () use ($mahasiswa, $user, $validated): void {
            $studentUpdates = [
                'nama' => $validated['nama'],
                'program_studi' => $validated['program_studi'],
            ];
            if (array_key_exists('angkatan', $validated)) {
                $studentUpdates['angkatan'] = $validated['angkatan'];
            }
            $mahasiswa->update($studentUpdates);
            $user->update([
                'name' => $validated['nama'],
                'email' => $validated['email'],
            ]);
        });

        return response()->json([
            'message' => 'Informasi profil berhasil diperbarui.',
            'data' => $this->profileData($mahasiswa->fresh('user')),
        ]);
    }

    public function indexForKaprodi(): JsonResponse
    {
        $students = Mahasiswa::query()
            ->with('user')
            ->withCount([
                'pengajuan as jumlah_pengajuan',
                'pembimbing as jumlah_pembimbing_aktif' => fn ($query) => $query->where('status', 'aktif'),
            ])
            ->orderBy('nama')
            ->get()
            ->map(fn (Mahasiswa $mahasiswa) => [
                'id' => $mahasiswa->id,
                'nim' => $mahasiswa->nim,
                'nama' => $mahasiswa->nama,
                'program_studi' => $mahasiswa->program_studi,
                'angkatan' => $mahasiswa->angkatan,
                'email' => $mahasiswa->user?->email,
                'jumlah_pengajuan' => $mahasiswa->jumlah_pengajuan,
                'memiliki_pembimbing_aktif' => $mahasiswa->jumlah_pembimbing_aktif > 0,
            ]);

        return response()->json(['data' => $students]);
    }

    private function currentStudent(Request $request): Mahasiswa
    {
        $mahasiswa = $request->user()?->mahasiswa;
        abort_if($mahasiswa === null, 404, 'Profil mahasiswa tidak ditemukan.');

        return $mahasiswa->loadMissing('user');
    }

    /** @return array<string, mixed> */
    private function profileData(Mahasiswa $mahasiswa): array
    {
        return [
            'id' => $mahasiswa->id,
            'nim' => $mahasiswa->nim,
            'nama' => $mahasiswa->nama,
            'program_studi' => $mahasiswa->program_studi,
            'angkatan' => $mahasiswa->angkatan,
            'email' => $mahasiswa->user?->email,
        ];
    }
}
