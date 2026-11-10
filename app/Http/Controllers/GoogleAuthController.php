<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * One-click "Lanjutkan dengan Google": signs in an existing account or creates a new one.
 */
class GoogleAuthController extends Controller
{
    /** Whether Google client credentials are set in .env. */
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /**
     * Send the user to Google's consent screen.
     */
    public function redirect(): RedirectResponse|SymfonyRedirect
    {
        if (!self::enabled()) {
            return redirect()->route('login')->with('error', 'Masuk dengan Google belum diaktifkan di server ini.');
        }

        return Socialite::driver('google')->redirect();
    }

    /**
     * Google sends the user back here: find, link or create the account and log in.
     */
    public function callback(Request $request): RedirectResponse
    {
        if (!self::enabled()) {
            return redirect()->route('login')->with('error', 'Masuk dengan Google belum diaktifkan di server ini.');
        }

        // User pressed "Cancel" on Google's screen
        if ($request->filled('error')) {
            return redirect()->route('login')->with('error', 'Masuk dengan Google dibatalkan.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Google login failed: ' . $e->getMessage());

            return redirect()->route('login')->with('error', 'Gagal masuk dengan Google. Silakan coba lagi.');
        }

        $email = strtolower((string) $googleUser->getEmail());
        $emailVerified = (bool) ($googleUser->user['email_verified'] ?? $googleUser->user['verified_email'] ?? false);

        if ($email === '' || !$emailVerified) {
            return redirect()->route('login')->with('error', 'Akun Google Anda belum memiliki email terverifikasi.');
        }

        $user = User::where('google_id', $googleUser->getId())->first();

        if (!$user) {
            $user = User::where('email', $email)->first();

            if ($user) {
                // Existing email/password account: link it to this Google account
                $user->forceFill([
                    'google_id' => $googleUser->getId(),
                    'avatar_url' => $user->avatar_url ?: $googleUser->getAvatar(),
                ])->save();
            } else {
                $user = User::create([
                    'name' => $googleUser->getName() ?: strstr($email, '@', true),
                    'email' => $email,
                    'password' => null,
                ]);
                $user->forceFill([
                    'google_id' => $googleUser->getId(),
                    'avatar_url' => $googleUser->getAvatar(),
                ]);
                $isNew = true;
            }
        }

        // Google already verified this address
        if (!$user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()]);
        }
        $user->save();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $message = isset($isNew)
            ? 'Akun FoodCycle Anda berhasil dibuat dengan Google. Selamat datang, ' . $user->name . '!'
            : 'Selamat datang kembali di FoodCycle, ' . $user->name . '!';

        return redirect()->intended(route('dashboard'))->with('success', $message);
    }
}
