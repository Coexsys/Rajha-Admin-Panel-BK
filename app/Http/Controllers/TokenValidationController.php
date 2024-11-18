<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\TokenRepository;

class TokenValidationController extends Controller
{
    public function validateToken(Request $request, TokenRepository $tokenRepository)
    {
        // Extract the token from the request
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['message' => 'Token not provided', 'valid' => false], 401);
        }

        // Decode and validate the token
        $user = Auth::guard('api')->user();

        if (!$user) {
            return response()->json(['message' => 'Invalid token','valid' => false], 401);
        }

        return response()->json([
            'message' => 'Token is valid',
            'valid' => true,
            'userinfo' => $user
        ], 200);
    }
}
