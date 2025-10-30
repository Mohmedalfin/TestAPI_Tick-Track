<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Http\Resources\UserResource;
use App\Http\Requests\RegisterStoreRequest;
use App\Models\User;

use Exception;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        try {
            // Coba autentikasi email dan password
            if (!Auth::attempt($request->only('email', 'password'))) {
                return response()->json([
                    'message' => 'Unauthorized',
                    'data' => null
                ], 401);
            }

            // Jika berhasil, ambil user yang sedang login
            $user = Auth::user();

            // Buat token menggunakan Laravel Sanctum
            $token = $user->createToken('auth_token')->plainTextToken;

            // Kirimkan respons sukses
            return response()->json([
                'message' => 'Login Berhasil',
                'data' => [
                    'token' => $token,
                    'user' => new UserResource($user)
                ]
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function me(){
        try{
            $user = Auth::user();

            return response()->json([
                'message' => 'Profile user berhasil diambil',
                'data' => new UserResource($user)
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(){
        try{
            $user = Auth::user();
            $user->currentAccessToken()->delete();

            return response()->json([
                'message' => 'Logout Berhasil',
                'data' => null
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function register(RegisterStoreRequest $request)
    {
        $data = $request->validated();

        DB::beginTransaction();

        try {
            // Simpan user baru
            $user = new User;
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->password = Hash::make($data['password']);
            $user->save();

            // Buat token
            $token = $user->createToken('auth_token')->plainTextToken;

            DB::commit();

            // Kembalikan response sukses
            return response()->json([
                'message' => 'Register berhasil bro',
                'data' => [
                    'token' => $token,
                    'user'  => new UserResource($user),
                ]
            ], 201);

        } catch (Exception $e) {
            DB::rollBack(); // rollback penting kalau gagal!

            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
