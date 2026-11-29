<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $key = $this->rateLimitKey($request, 'student-login:');

        if ($response = $this->tooManyAttemptsResponse($key)) {
            return $response;
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()
                ->withErrors(['email' => 'These credentials do not match our records.'])
                ->onlyInput('email');
        }

        if (Auth::user()->isAdmin()) {
            $this->clearAuthSession($request);
            RateLimiter::hit($key, 60);

            return back()
                ->withErrors(['email' => 'Admins must use the admin login page.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('success', 'Welcome back!');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'student_id' => 'required|string|max:50|unique:users,student_id',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'student_id' => $validated['student_id'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => 'user',
            'is_verified' => false,
            'status' => 'active',
        ]);

        Payment::create([
            'user_id' => $user->id,
            'purpose' => 'registration',
            'amount' => 1000,
            'transaction_id' => 'PENDING-'.$user->id.'-'.time(),
            'status' => 'pending',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('onboarding')
            ->with('success', 'Account created. Complete the verification payment to continue.');
    }

    public function logout(Request $request)
    {
        $this->clearAuthSession($request);

        return redirect()->route('home')
            ->with('success', 'You have been logged out.');
    }

    public function showAdminLogin(Request $request)
    {
        if (Auth::check()) {
            if (Auth::user()->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            $this->clearAuthSession($request);
        }

        return view('auth.admin-login');
    }

    public function adminLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $key = $this->rateLimitKey($request, 'admin-login:');

        if ($response = $this->tooManyAttemptsResponse($key)) {
            return $response;
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()
                ->withErrors(['email' => 'Invalid admin credentials.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user->isAdmin() || $user->isSuspended()) {
            $message = $user->isSuspended()
                ? 'Your admin account has been suspended.'
                : 'This account does not have admin access.';

            $this->clearAuthSession($request);
            RateLimiter::hit($key, 60);

            return back()
                ->withErrors(['email' => $message])
                ->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        AdminActivityLog::record(
            'admin.login',
            "Admin {$user->email} logged in",
            User::class,
            $user->id
        );

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Admin session started.');
    }

    private function rateLimitKey(Request $request, string $prefix): string
    {
        return $prefix.strtolower((string) $request->input('email')).':'.$request->ip();
    }

    private function tooManyAttemptsResponse(string $key)
    {
        if (! RateLimiter::tooManyAttempts($key, 5)) {
            return null;
        }

        return back()
            ->withErrors([
                'email' => 'Too many login attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
            ])
            ->onlyInput('email');
    }

    private function clearAuthSession(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
