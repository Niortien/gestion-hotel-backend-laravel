<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    /**
     * POST /api/auth/login
     */
    #[OA\Post(
        path: '/auth/login',
        summary: 'Connexion utilisateur',
        description: "Authentifie un utilisateur avec email/mot de passe et retourne un access token (7 jours) et un refresh token (30 jours). Les tokens précédents de l'utilisateur sont révoqués.",
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'admin@hotelpms.sn'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: 'secret123'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Connexion réussie',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'access_token', type: 'string'),
                        new OA\Property(property: 'refresh_token', type: 'string'),
                        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Identifiants invalides',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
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
    #[OA\Post(
        path: '/auth/refresh',
        summary: "Rafraîchir l'access token",
        description: "Échange un refresh token valide contre un nouvel access token. Révoque tous les access tokens existants de l'utilisateur.",
        tags: ['Auth'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['refresh_token'],
                properties: [
                    new OA\Property(property: 'refresh_token', type: 'string'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Nouveau token généré',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'access_token', type: 'string'),
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: 'Refresh token invalide ou expiré',
                content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')
            ),
            new OA\Response(response: 422, description: 'Erreur de validation'),
        ]
    )]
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
