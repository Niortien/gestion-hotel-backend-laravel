<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * POST /api/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return $this->errorResponse('Invalid credentials', 401, $request, 'Unauthorized');
        }

        // Revoke existing tokens before issuing new ones
        $user->tokens()->delete();

        $accessToken  = $user->createToken('access-token', ['*'], now()->addDays(7));
        $refreshToken = $user->createToken('refresh-token', ['refresh'], now()->addDays(30));

        return response()->json([
            'access_token'  => $accessToken->plainTextToken,
            'refresh_token' => $refreshToken->plainTextToken,
            'user'          => [
                'id'    => $user->id,
                'email' => $user->email,
                'role'  => $user->role,
            ],
        ]);
    }

    /**
     * POST /api/auth/refresh
     */
    public function refresh(Request $request): JsonResponse
    {
        $request->validate([
            'refresh_token' => 'required|string',
        ]);

        $rawToken   = $request->refresh_token;
        $tokenModel = PersonalAccessToken::findToken($rawToken);

        if (! $tokenModel) {
            return $this->errorResponse('Invalid or expired refresh token', 401, $request, 'Unauthorized');
        }

        // Must have 'refresh' ability
        if (! $tokenModel->can('refresh')) {
            return $this->errorResponse('Invalid or expired refresh token', 401, $request, 'Unauthorized');
        }

        // Check expiry
        if ($tokenModel->expires_at && $tokenModel->expires_at->isPast()) {
            $tokenModel->delete();

            return $this->errorResponse('Refresh token expired', 401, $request, 'Unauthorized');
        }

        /** @var User $user */
        $user = $tokenModel->tokenable;

        // Revoke all non-refresh (access) tokens
        $user->tokens()->where('name', '!=', 'refresh-token')->delete();

        // Create new access token
        $accessToken = $user->createToken('access-token', ['*'], now()->addDays(7));

        return response()->json([
            'access_token' => $accessToken->plainTextToken,
        ]);
    }
}
