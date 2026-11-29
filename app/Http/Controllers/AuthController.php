<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {

            $user = Auth::user();

            if ($user->isSuspended()) {
                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Your account has been suspended. Please contact the administrator.',
                ]);
            }

            $request->session()->regenerate();

            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'))
                    ->with('success', 'Welcome to Admin Dashboard, ' . $user->name . '!');
            }

            return redirect()->intended(route('home'))
                ->with('success', 'Welcome back, ' . $user->name . '!');
        }

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'student_id' => 'required|string|max:50|unique:users,student_id',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:6|confirmed',
            'id_card_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        // Upload student ID card image
        $imagePath = null;

        if ($request->hasFile('id_card_image')) {
            $file = $request->file('id_card_image');

            $filename = time() . '_' . uniqid() . '.' .
                $file->getClientOriginalExtension();

            $destination = public_path('uploads/id_cards');

            if (!file_exists($destination)) {
                mkdir($destination, 0777, true);
            }

            $file->move($destination, $filename);

            $imagePath = 'uploads/id_cards/' . $filename;
        }

        // Create student and registration payment together
        $user = DB::transaction(function () use ($validated, $imagePath) {

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'student_id' => $validated['student_id'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'id_card_image' => $imagePath,
                'is_verified' => false,
                'role' => 'user',
                'status' => 'active',
            ]);

            // Create registration fee payment record
            Payment::create([
                'user_id' => $user->id,
                'purpose' => 'registration',
                'amount' => 1000,
                'status' => 'pending',
            ]);

            return $user;
        });

        // Login student after registration
        Auth::login($user);

        $request->session()->regenerate();

        // Redirect to registration payment page
        return redirect()->route('onboarding')->with(
            'success',
            'Registration successful! Please complete your ৳1000 registration payment.'
        );
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with(
            'success',
            'You have been logged out.'
        );
    }
}
