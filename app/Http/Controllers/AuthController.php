<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function profile(Request $request)
    {
        return $request->user()->only(['id', 'name', 'email']);
    }

    public function register(Request $request)
    {
        $request->merge(['email' => $request->string('email')->lower()->toString()]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        $user = User::create($data);

        return response()->json(['user' => $user->only(['id', 'name', 'email'])], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:72']);
        $user = User::where('email', strtolower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }
        $token = bin2hex(random_bytes(32));
        $expires = now()->addDay();
        $user->forceFill(['api_token_hash' => hash('sha256', $token), 'api_token_expires_at' => $expires])->save();

        return ['token' => $token, 'token_type' => 'Bearer', 'expires_at' => $expires, 'user' => $user->only(['id', 'name', 'email'])];
    }

    public function logout(Request $request)
    {
        User::whereKey($request->user()->id)->where('api_token_hash', $request->user()->api_token_hash)
            ->update(['api_token_hash' => null, 'api_token_expires_at' => null]);

        return response()->noContent();
    }
}
