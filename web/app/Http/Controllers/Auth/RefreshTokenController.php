<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\TokenStoreRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Laravel\Sanctum\PersonalAccessToken;

class RefreshTokenController extends Controller
{
    public function refreshToken(TokenStoreRequest $request): JsonResponse
    {
        $tenant = $request->attributes->get('tenant');
        if ($tenant === null) {
            return response()->json(['status' => false, 'message' => trans('all.message.token_is_invalid')], 401);
        }

        $storedToken = PersonalAccessToken::findToken($request->token);
        $user = $storedToken?->tokenable;

        if (
            $storedToken === null
            || !$user instanceof User
            || $user->tenant_id === null
            || (int) $user->tenant_id !== (int) $tenant->getKey()
        ) {
            return response()->json(['status' => false, 'message' => trans('all.message.token_is_invalid')], 401);
        }

        // Rotate the token: a successfully refreshed token invalidates the old one.
        $newToken = $user->createToken('auth_token')->plainTextToken;
        $storedToken->delete();

        return new JsonResponse(['token' => $newToken], 201);
    }
}
