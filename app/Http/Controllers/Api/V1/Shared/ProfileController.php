<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    use ApiResponse;

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['sometimes', 'string', 'min:3', 'max:180'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
        ]);

        $user = $request->user();
        $updates = array_intersect_key($validated, array_flip(['full_name', 'phone']));
        if ($updates !== []) {
            $updates['updated_at'] = now();
            DB::table('users')->where('id_user', $user->id_user)->update($updates);
        }

        return $this->success($this->profile($user->fresh()), 'Profil berhasil diperbarui');
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $user = $request->user();
        if (! Hash::check($validated['current_password'], $user->getAuthPassword())) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini tidak sesuai.',
                'errors' => ['current_password' => ['Kata sandi saat ini tidak sesuai.']],
            ], 422);
        }

        DB::table('users')->where('id_user', $user->id_user)->update([
            'password' => Hash::make($validated['password']),
            'updated_at' => now(),
        ]);

        return $this->success(null, 'Kata sandi berhasil diperbarui');
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $path = $validated['avatar']->store('avatars', 'public');
        $role = strtoupper((string) $user->role);

        $profileTable = match ($role) {
            'STUDENT' => 'students',
            'CLIENT' => 'clients',
            'COMPANY' => 'companies',
            default => null,
        };
        $column = match ($role) {
            'STUDENT' => 'profile_photo',
            'CLIENT' => 'profile_photo',
            'COMPANY' => 'logo',
            default => null,
        };

        if ($profileTable && $column) {
            DB::table($profileTable)->where('id_user', $user->id_user)->update([
                $column => $path,
                'updated_at' => now(),
            ]);
        }

        return $this->success([
            'url' => Storage::disk('public')->url($path),
        ], 'Avatar berhasil diunggah');
    }

    private function profile($user): array
    {
        $role = strtoupper((string) $user->role);
        $profile = match ($role) {
            'STUDENT' => DB::table('students')->where('id_user', $user->id_user)->first(),
            'CLIENT' => DB::table('clients')->where('id_user', $user->id_user)->first(),
            'COMPANY' => DB::table('companies')->where('id_user', $user->id_user)->first(),
            'ADMIN' => DB::table('admins')->where('id_user', $user->id_user)->first(),
            default => null,
        };

        return [
            'id_user' => (int) $user->id_user,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $role,
            'account_status' => $user->account_status ?? 'ACTIVE',
            'profile' => $profile,
        ];
    }
}
