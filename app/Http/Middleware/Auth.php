<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Models\CxsUser;

class Auth
{
    public function handle(Request $request, Closure $next): JsonResponse
    {
        $token = $request->header('Authorization');

        if ($token === null || trim($token) === '') {
            return response()->json([
                'message' => 'Unauthorized',
            ], 200);
        }

        try {
            $user = JWTAuth::parseToken()->authenticate();
            $payload = JWTAuth::getPayload();
            // $payload = JWTAuth::setToken($token)->getPayload();
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 400);
        }

        $userid = $payload->get('sub');

        $user = CxsUser::query()->where('id', $userid)->first();
        // dd($user);

        if ($user === null) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 400);
        }

        $request->user = $user;

        return $next($request);
    }
}
