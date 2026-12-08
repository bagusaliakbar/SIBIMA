<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', 'string', 'in:mahasiswa,dosen'],
            'identifier' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._\-\/\s]+$/', 'unique:'.User::class.',identifier'],
            'username' => ['nullable', 'string', 'max:50', 'unique:'.User::class.',username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class.',email'],
            'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];

        if ($request->role === 'mahasiswa') {
            $rules['entry_year'] = ['required', 'integer', 'min:2000', 'max:' . (date('Y') + 1)];
        }

        if (config('services.turnstile.secret_key') && ! app()->environment('testing')) {
            $rules['cf-turnstile-response'] = ['required', new \App\Rules\Turnstile];
        }

        $validated = $request->validate($rules, [
            'cf-turnstile-response.required' => 'Mohon selesaikan verifikasi keamanan Cloudflare Turnstile.',
        ]);

        $username = !empty($validated['username']) ? $validated['username'] : $validated['identifier'];

        $googleId = null;
        $googleEmail = null;
        $pendingGoogle = $request->session()->get('google_pending_registration');
        if (
            is_array($pendingGoogle)
            && !empty($pendingGoogle['google_id'])
            && !empty($pendingGoogle['email'])
            && (int) ($pendingGoogle['expires_at'] ?? 0) >= now()->timestamp
            && strtolower((string) $pendingGoogle['email']) === strtolower((string) $validated['email'])
            && !User::where('google_id', (string) $pendingGoogle['google_id'])->exists()
        ) {
            $googleId = (string) $pendingGoogle['google_id'];
            $googleEmail = strtolower((string) $pendingGoogle['email']);
        }
        $request->session()->forget('google_pending_registration');

        $githubId = null;
        $githubEmail = null;
        $githubUsername = null;
        $pendingGithub = $request->session()->get('github_pending_registration');
        if (
            is_array($pendingGithub)
            && !empty($pendingGithub['github_id'])
            && !empty($pendingGithub['email'])
            && (int) ($pendingGithub['expires_at'] ?? 0) >= now()->timestamp
            && strtolower((string) $pendingGithub['email']) === strtolower((string) $validated['email'])
            && !User::where('github_id', (string) $pendingGithub['github_id'])->exists()
        ) {
            $githubId = (string) $pendingGithub['github_id'];
            $githubEmail = strtolower((string) $pendingGithub['email']);
            $githubUsername = filled($pendingGithub['username'] ?? null)
                ? trim((string) $pendingGithub['username'])
                : null;
        }
        $request->session()->forget('github_pending_registration');

        $user = User::create([
            'name' => $validated['name'],
            'role' => $validated['role'],
            'identifier' => $validated['identifier'],
            'username' => $username,
            'email' => $validated['email'],
            'google_id' => $googleId,
            'google_email' => $googleEmail,
            'github_id' => $githubId,
            'github_email' => $githubEmail,
            'github_username' => $githubUsername,
            'entry_year' => $validated['entry_year'] ?? null,
            'phone_number' => $validated['phone_number'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => false,
        ]);

        event(new Registered($user));

        ActivityLog::create([
            'user_id'     => $user->id,
            'activity'    => 'Registrasi Akun',
            'description' => "Pengguna baru {$user->name} ({$user->role}) mendaftar akun baru dengan Identitas {$user->identifier}.",
            'module'      => 'Auth',
            'ip_address'  => request()->ip(),
            'user_agent'  => request()->userAgent(),
        ]);

        return redirect()->route('login')->with('status', 'Registrasi berhasil! Akun Anda sedang menunggu validasi dari Admin.');
    }
}

