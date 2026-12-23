<?php

namespace App\Http\Controllers;

use App\Models\Recipe;
use App\Models\User;
use App\Support\Character;
use App\Support\KitchenSetup;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Handle user authentication.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        // Brute-force protection: max 5 failed attempts per email + IP, then a 60-second lockout
        $throttleKey = Str::transliterate(Str::lower($credentials['email']) . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali di FoodCycle, ' . Auth::user()->name . '!');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    /**
     * Show the registration form.
     */
    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    /**
     * Handle user registration.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'dietary_preferences' => ['nullable', 'array'],
            'dietary_preferences.*' => ['string', 'max:100'],
            'available_tools' => ['nullable', 'array'],
            'available_tools.*' => ['string', 'max:100'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'dietary_preferences' => $validated['dietary_preferences'] ?? ['Halal'],
            'available_tools' => $validated['available_tools'] ?? KitchenSetup::BASIC_TOOLS,
        ]);

        // Sends the email verification link (User implements MustVerifyEmail)
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Akun berhasil dibuat! Kami juga mengirim tautan verifikasi ke email Anda.');
    }

    /**
     * Permanently delete the logged-in user's account, recipes, photos, pantry and meal plans.
     */
    public function destroyAccount(Request $request): RedirectResponse
    {
        // Google-only accounts have no password: the typed HAPUS is the confirmation
        $request->validate([
            'delete_password' => $request->user()->hasPassword() ? ['required', 'current_password'] : ['nullable'],
            'delete_confirm' => ['required', 'in:HAPUS'],
        ], [
            'delete_password.required' => 'Masukkan kata sandi untuk mengonfirmasi.',
            'delete_password.current_password' => 'Kata sandi tidak cocok.',
            'delete_confirm.in' => 'Ketik HAPUS (huruf besar) untuk mengonfirmasi.',
            'delete_confirm.required' => 'Ketik HAPUS (huruf besar) untuk mengonfirmasi.',
        ]);

        $user = $request->user();

        // Recipe rows, pantry items and meal plans cascade with the user; photo files must be removed by hand
        $disk = Storage::disk('public');
        foreach ($user->recipes()->whereNotNull('image_path')->pluck('image_path') as $path) {
            $disk->delete($path);
        }

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Akun Anda beserta seluruh datanya telah dihapus. Terima kasih sudah memakai FoodCycle.');
    }

    /**
     * "Please verify your email" page.
     */
    public function verificationNotice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : view('auth.verify-email');
    }

    /**
     * Mark the email as verified (link from the verification email).
     */
    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('dashboard')->with('success', 'Email Anda berhasil diverifikasi. Terima kasih!');
    }

    /**
     * Send a new verification link.
     */
    public function resendVerification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Tautan verifikasi baru telah dikirim ke ' . $request->user()->email . '.');
    }

    /**
     * Update user dietary preferences & cooking tools.
     */
    public function updatePreferences(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'dietary_preferences' => ['nullable', 'array'],
            'dietary_preferences.*' => ['string', 'max:100'],
            'available_tools' => ['nullable', 'array'],
            'available_tools.*' => ['string', 'max:100'],
        ]);

        $user->update([
            'dietary_preferences' => $validated['dietary_preferences'] ?? [],
            'available_tools' => $validated['available_tools'] ?? [],
        ]);

        return back()->with('success', 'Dapurmu sudah disesuaikan.');
    }

    /**
     * The profile: who the user is, what they made, and their account settings.
     */
    public function profile(): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('profile', ['user' => $user, 'stats' => [
            'recipes' => $user->recipes()->count(),
            'saved' => $user->savedRecipes()->count(),
            'pantry' => $user->pantryItems()->count(),
        ]]);
    }

    /**
     * Choose the food character that is the photo of the user.
     */
    public function updateCharacter(Request $request): RedirectResponse
    {
        $validated = $request->validate(['character' => ['required', Rule::in(Character::keys())]]);
        Auth::user()->update($validated);

        return back()->with('success', 'Foto profilmu sudah diganti.');
    }

    /**
     * Update name and email.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $user->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
        ]));

        return back()->with('success', 'Nama dan emailmu sudah disimpan.');
    }

    /**
     * Update customer password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        // Google-only accounts set their first password without a current one
        $validated = $request->validate([
            'current_password' => $user->hasPassword() ? ['required', 'string', 'current_password'] : ['nullable'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Kata sandi barumu sudah disimpan.');
    }

    /**
     * Handle user logout.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'Anda telah berhasil keluar. Sampai jumpa kembali!');
    }
}
