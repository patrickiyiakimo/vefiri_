<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\LoginNotificationMail;
use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('admin.auth.login', [
            'canClaimAdmin' => ! $this->adminExists(),
        ]);
    }

    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'admin-login:'.Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many admin login attempts. Please try again later.',
            ]);
        }

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'The email address or password is incorrect.',
            ]);
        }

        $user = $request->user();

        if (! $user->isAdmin() || $user->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'These credentials do not have access to the admin dashboard.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        Mail::to($user)->queue(new LoginNotificationMail(
            $user,
            now()->format('M j, Y \a\t g:i A T'),
            $request->ip(),
            Str::limit((string) $request->userAgent(), 120, '...'),
        ));

        return $this->authenticated($request, 'Signed in to the admin dashboard.');
    }

    public function showRegister(): View|RedirectResponse
    {
        if ($this->adminExists()) {
            return redirect()->route('admin.login')
                ->with('status', 'An administrator account already exists. Sign in instead.');
        }

        return view('admin.auth.register');
    }

    public function register(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($data): User {
            if ($this->adminExists(lock: true)) {
                throw ValidationException::withMessages([
                    'email' => 'An administrator account has already been created.',
                ]);
            }

            return User::create([
                ...$data,
                'role' => UserRole::Admin,
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        Mail::to($user)->queue(new WelcomeMail($user));

        return $this->authenticated($request, 'Administrator account created. Welcome to the Vefiri admin dashboard.');
    }

    private function adminExists(bool $lock = false): bool
    {
        $query = User::query()
            ->withTrashed()
            ->where('role', UserRole::Admin);

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->exists();
    }

    private function authenticated(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'redirect' => route('admin.dashboard'),
            ]);
        }

        return redirect()->route('admin.dashboard')->with('status', $message);
    }
}
