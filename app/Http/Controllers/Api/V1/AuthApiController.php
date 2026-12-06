<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthApiController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'password' => Hash::make($validated['password']),
            'role' => UserRole::NonMember,
            'account_status' => AccountStatus::Pending,
        ]);

        $token = $user->createToken($validated['device_name'] ?? 'android-app')->plainTextToken;

        AuditLogger::record('api.non_member.registered', $user, $user, null, [
            'role' => $user->role->value,
            'account_status' => $user->account_status->value,
        ], $request);

        return response()->json([
            'message' => 'Non-Member registration submitted and awaiting Admin approval.',
            'token' => $token,
            'user' => $this->serializeUser($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $throttleKey = 'api-login:'.Str::lower($validated['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return response()->json([
                'message' => 'Too many login attempts. Please wait before trying again.',
            ], 429);
        }

        $user = User::query()->where('email', Str::lower($validated['email']))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if (! $user->role->canAccessMobile()) {
            return response()->json([
                'message' => 'Mobile app access is restricted to Members, Non-Members, and Machine Operators. Please use the Web Portal.',
            ], 403);
        }

        RateLimiter::clear($throttleKey);
        $token = $user->createToken($validated['device_name'] ?? 'android-app')->plainTextToken;

        AuditLogger::record('api.auth.login', $user, $user, null, ['role' => $user->role->value], $request);

        return response()->json([
            'token' => $token,
            'user' => $this->serializeUser($user->load('memberProfile')),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load('memberProfile');

        return response()->json(['user' => $this->serializeUser($user)]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->currentAccessToken()?->delete();

        AuditLogger::record('api.auth.logout', $user, $user, null, null, $request);

        return response()->json(['message' => 'Signed out successfully.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'account_status' => $user->account_status->value,
            'rejection_reason' => $user->rejection_reason,
            'member_profile' => $user->memberProfile,
        ];
    }
}
