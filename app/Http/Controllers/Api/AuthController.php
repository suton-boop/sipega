<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required_without_all:email,nip|string',
            'email' => 'required_without_all:login,nip|string',
            'nip' => 'required_without_all:login,email|string',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:120',
            'device_id' => 'nullable|string|max:191',
        ]);

        $identifier = trim((string) ($request->input('login') ?? $request->input('nip') ?? $request->input('email')));

        $user = User::where('email', $identifier)
            ->orWhere('nip', $identifier)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'NIP/Email atau kata sandi salah.',
            ], 401);
        }

        if (isset($user->is_active) && ! $user->is_active) {
            return response()->json([
                'message' => 'Akun pegawai sedang tidak aktif. Hubungi admin kepegawaian.',
            ], 403);
        }

        $deviceName = $request->input('device_name', 'sipega-android');
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->load('jobClass')),
            'menus' => $this->menuFlags(),
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logout berhasil',
        ], 200);
    }

    public function profile(Request $request)
    {
        return response()->json([
            'user' => new UserResource($request->user()->load('jobClass')),
            'menus' => $this->menuFlags(),
        ], 200);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'phone' => 'nullable|string|max:30',
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => new UserResource($user->fresh()->load('jobClass')),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Kata sandi saat ini tidak sesuai.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    protected function menuFlags(): array
    {
        return [
            'home' => Setting::isMenuEnabled('menu_home'),
            'arsip' => Setting::isMenuEnabled('menu_arsip'),
            'kinerja' => Setting::isMenuEnabled('menu_kinerja'),
            'presensi' => Setting::isMenuEnabled('menu_presensi'),
            'kedinasan' => Setting::isMenuEnabled('menu_presensi_kedinasan'),
            'tools' => Setting::isMenuEnabled('menu_tools_digital'),
            'mik' => Setting::isMenuEnabled('menu_mik'),
            'cuti' => Setting::isMenuEnabled('menu_cuti'),
        ];
    }
}
