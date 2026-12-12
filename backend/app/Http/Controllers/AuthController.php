<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'nim' => ['required', 'string', 'max:255', 'unique:mahasiswa,nim'],
            'program_studi' => ['required', 'string', 'max:255'],
            'angkatan' => ['required', 'integer', 'between:1901,2155'],
        ]);

        [$user, $mahasiswa] = DB::transaction(function () use ($validated): array {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $user->forceFill(['role' => 'mahasiswa', 'nip' => null])->save();

            $mahasiswa = $user->mahasiswa()->create([
                'nim' => $validated['nim'],
                'nama' => $validated['name'],
                'program_studi' => $validated['program_studi'],
                'angkatan' => $validated['angkatan'],
            ]);

            return [$user, $mahasiswa];
        });

        $user->setRelation('mahasiswa', $mahasiswa);
        $token = $user->createToken('thesis-guidance-system', ['mahasiswa'])->plainTextToken;

        return response()->json([
            'message' => 'Registrasi akun mahasiswa berhasil.',
            'data' => [
                'user' => $this->userData($user),
                'token' => $token,
            ],
        ], Response::HTTP_CREATED);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(['mahasiswa', 'kaprodi'])],
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $role = $validated['role'];
        $identifier = $validated['identifier'];

        if ($role === 'kaprodi' && preg_match('/\A[0-9]{10}\z/', $identifier) !== 1) {
            throw ValidationException::withMessages([
                'identifier' => ['NIP harus terdiri atas tepat 10 digit.'],
            ]);
        }

        $user = match ($role) {
            'mahasiswa' => Mahasiswa::query()
                ->with('user')
                ->where('nim', $identifier)
                ->first()
                ?->user,
            'kaprodi' => User::query()
                ->where('nip', $identifier)
                ->first(),
        };

        if (
            ! ($user instanceof User)
            || $user->role !== $role
            || ! Hash::check($validated['password'], $user->password)
        ) {
            return response()->json([
                'message' => 'NIM/NIP atau kata sandi tidak sesuai.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $user->loadMissing('mahasiswa');
        $plainTextToken = $user->createToken('thesis-guidance-system', [$role])->plainTextToken;

        return response()->json([
            'message' => 'Autentikasi berhasil.',
            'data' => [
                'user' => $this->userData($user),
                'token' => $plainTextToken,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $currentToken = $request->user()?->currentAccessToken();

        if (! ($currentToken instanceof PersonalAccessToken)) {
            return response()->json([
                'message' => 'Sesi autentikasi tidak valid.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $currentToken->delete();
        Auth::forgetGuards();

        return response()->json([
            'message' => 'Anda telah keluar dari SIBITA.',
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing('mahasiswa');

        return response()->json([
            'data' => $this->userData($user),
        ]);
    }

    /** @return array<string, int|string|null> */
    private function userData(User $user): array
    {
        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'identifier' => match ($user->role) {
                'mahasiswa' => $user->mahasiswa?->nim,
                'kaprodi' => $user->nip,
                default => null,
            },
        ];
    }
}
