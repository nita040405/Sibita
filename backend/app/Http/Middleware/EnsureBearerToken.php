<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureBearerToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($request->bearerToken() === null || ! ($token instanceof PersonalAccessToken)) {
            return response()->json([
                'message' => 'Bearer token diperlukan.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (
            ! in_array($user->role, ['mahasiswa', 'kaprodi'], true)
            || ! $token->can($user->role)
        ) {
            return response()->json([
                'message' => 'Token tidak memiliki akses yang sesuai.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
