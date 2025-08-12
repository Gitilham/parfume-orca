<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class RegisteredUserController extends Controller
{
    /**
     * Tampilkan halaman register.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Proses register user baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'whatsapp' => ['required', 'string', 'max:20', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Generate OTP 6 digit
        $otp = rand(100000, 999999);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'whatsapp' => $request->whatsapp,
            'password' => Hash::make($request->password),
            'otp' => $otp,
            'otp_expires_at' => Carbon::now()->addMinutes(5), // OTP berlaku 5 menit
            'is_verified' => false,
        ]);

        // Kirim OTP ke WhatsApp
        $this->sendOtpToWhatsapp($request->whatsapp, $otp);

        event(new Registered($user));

        // Jangan login langsung, arahkan ke halaman verifikasi OTP
        return redirect()->route('verification.otp', ['whatsapp' => $request->whatsapp])
                         ->with('status', 'Kode OTP telah dikirim ke WhatsApp Anda.');
    }

    /**
     * Fungsi kirim OTP via WhatsApp (contoh pakai Fonnte API).
     */
    private function sendOtpToWhatsapp(string $whatsapp, string $otp): void
    {
        // Pastikan nomor format internasional (contoh: 628xxxx)
        $message = "Kode OTP Anda adalah: {$otp}. Berlaku selama 5 menit.";

        // Contoh kirim pakai API Fonnte
        Http::withHeaders([
            'Authorization' => env('FONNTE_API_KEY'),
        ])->post('https://api.fonnte.com/send', [
            'target' => $whatsapp,
            'message' => $message,
        ]);
    }
}
