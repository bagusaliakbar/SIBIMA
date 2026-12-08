<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            $status = Password::sendResetLink(
                $request->only('email')
            );
        } catch (\Throwable $e) {
            Log::error('Password reset email failed to send', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
            ]);

            $message = WhatsAppOtpController::isAvailable()
                ? 'Layanan email sedang mengalami gangguan saat mengirim tautan reset password. Silakan gunakan tab OTP WhatsApp atau coba lagi beberapa saat lagi.'
                : 'Layanan email sedang mengalami gangguan saat mengirim tautan reset password. Silakan coba lagi beberapa saat lagi atau hubungi Admin.';

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
