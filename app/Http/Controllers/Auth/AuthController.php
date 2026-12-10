<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PortalNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return redirect()->to(PortalNavigation::homeRouteFor($user));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['email' => "Too many login attempts. Please try again in {$seconds} seconds."])
                ->onlyInput('email');
        }

        if (! Auth::attempt([
            'email' => Str::lower($credentials['email']),
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['email' => 'The provided credentials do not match our records.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        AuditLogger::record('auth.login', $user, $user, null, ['role' => $user->role->value], $request);

        return redirect()->intended(PortalNavigation::homeRouteFor($user));
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            /** @var User $user */
            $user = Auth::user();

            return redirect()->to(PortalNavigation::homeRouteFor($user));
        }

        $requestedType = (string) $request->query('type', 'non_member');
        $selectedType = in_array($requestedType, ['member', 'non_member'], true) ? $requestedType : 'non_member';

        return view('auth.register', [
            'selectedType' => $selectedType,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'account_type' => ['nullable', 'string', 'in:member,non_member'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'privacy_consent' => ['accepted'],
        ]);

        $accountType = (string) ($validated['account_type'] ?? 'non_member');
        $role = $accountType === 'member' ? UserRole::Member : UserRole::NonMember;

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'account_status' => AccountStatus::Pending,
        ]);

        AuditLogger::record($accountType.'.registered', $user, $user, null, [
            'role' => $role->value,
            'account_status' => AccountStatus::Pending->value,
        ], $request);

        Auth::login($user);
        $request->session()->regenerate();

        $roleLabel = $role === UserRole::Member ? 'Member' : 'Non-Member';

        return redirect()
            ->route('registration.status')
            ->with('status', "Your {$roleLabel} registration has been submitted and is awaiting SADACO Admin approval.");
    }

    public function registrationStatus(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('auth.registration-status', [
            'user' => $user,
            'portalUrl' => $user->isActive() ? PortalNavigation::homeRouteFor($user) : null,
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user) {
            AuditLogger::record('auth.logout', $user, $user, null, null, $request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out securely.');
    }
}
