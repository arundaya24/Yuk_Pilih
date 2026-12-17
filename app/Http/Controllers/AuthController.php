<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // A. Masuk: POST [domain]/api/auth/login
    public function login(Request $request)
    {
        $credentials = $request->only('username', 'password');

        if (empty($credentials['username']) || empty($credentials['password'])) {
            return response()->json([
                'error' => 'Unauthorized'
            ], 401);
        }

        if (!$token = auth('api')->attempt($credentials)) {
            return response()->json([
                'error' => 'Unauthorized'
            ], 401);
        }

        $user = auth('api')->user();

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60, // 86400 detik (24 jam)
            'is_default_password' => $user->is_default_password, // Tambahan bantu untuk frontend redirect
        ], 200);
    }

    // B. Keluar: POST [domain]/api/auth/logout
    public function logout()
    {
        auth('api')->logout();

        return response()->json([
            'message' => 'successfully logged out'
        ], 200);
    }

    // C. Ambil data akun yang sedang masuk: POST [domain]/api/auth/me
    public function me()
    {
        $user = auth('api')->user()->load('division');

        return response()->json([
            'id' => $user->id,
            'division_id' => $user->division_id,
            'division_name' => $user->division ? $user->division->name : null,
            'division' => $user->division ? [
                'id' => $user->division->id,
                'name' => $user->division->name,
            ] : null,
            'username' => $user->username,
            'role' => $user->role,
            'is_default_password' => (bool) $user->is_default_password,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ], 200);
    }

    // D. Atur ulang kata sandi: POST [domain]/api/auth/reset_password
    public function resetPassword(Request $request)
    {
        $request->validate([
            'old_password' => 'required|string',
            'new_password' => 'required|string',
        ]);

        $user = auth('api')->user();

        // Cek kecocokan kata sandi lama
        if (!Hash::check($request->old_password, $user->password)) {
            return response()->json([
                'message' => 'old password did not match'
            ], 422);
        }

        // Simpan password baru dan tandai bahwa kata sandi sudah bukan bawaan
        $user->password = Hash::make($request->new_password);
        $user->is_default_password = false;
        $user->save();

        // Nonaktifkan token yang sedang dipakai
        auth('api')->logout();

        return response()->json([
            'message' => 'reset success, user logged out'
        ], 200);
    }
}
