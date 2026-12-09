<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\LoginService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    /** Exchange credentials for a token. The plain token is returned only here. */
    public function login(LoginRequest $request, LoginService $login): JsonResponse
    {
        $user = $login->authenticateForToken(
            $request->validated('email'),
            $request->validated('password'),
            $request->validated('code'),
            $request->validated('recovery_code'),
            $request,
        );

        $token = $user->createToken($request->validated('device_name'));

        Audit::log('api.token_issued', ['user_id' => $user->id]);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => now()->addMinutes((int) config('sanctum.expiration'))->toIso8601String(),
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** Revoke the token used for this request. */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
