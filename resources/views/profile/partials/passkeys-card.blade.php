@php
    $userPasskeys = auth()->user()->passkeys()->get();
@endphp

<section class="p-6 sm:p-8 grid grid-cols-1 md:grid-cols-12 gap-5 md:gap-8 items-start" x-data="sibimaPasskeyRegister()">
    <div class="md:col-span-4">
        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
            Passkey (Sidik Jari / Face ID / Windows Hello)
        </h3>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
            Daftarkan biometrik perangkat (Windows Hello, Touch ID, Face ID, atau kunci keamanan) untuk masuk tanpa password.
        </p>
    </div>

    <div class="md:col-span-8 space-y-3">
        @if (session('status') === 'passkey-deleted')
            <div class="p-3 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 text-xs font-semibold">
                Passkey perangkat berhasil dihapus dari akun Anda.
            </div>
        @endif

        @if ($errors->has('passkey'))
            <div class="p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold">
                {{ $errors->first('passkey') }}
            </div>
        @endif

        <div x-show="statusMessage" x-cloak
             class="p-3 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60 text-xs font-semibold"
             x-text="statusMessage"></div>

        <div x-show="errorMessage" x-cloak
             class="p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 text-xs font-semibold"
             x-text="errorMessage"></div>

        @if ($userPasskeys->isNotEmpty())
            <div class="space-y-2.5">
                @foreach ($userPasskeys as $pk)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/50 border border-slate-200/80 dark:border-slate-800">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0 text-orange-600 dark:text-orange-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate">{{ $pk->name }}</span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                        {{ $pk->algorithm === -257 ? 'RS256' : 'ES256' }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    Ditambahkan {{ $pk->created_at?->locale('id')->diffForHumans() }}
                                    @if ($pk->last_used_at)
                                        &middot; Terakhir dipakai {{ $pk->last_used_at->locale('id')->diffForHumans() }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('profile.passkeys.destroy', $pk) }}" class="shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="h-8 px-3 rounded-lg text-xs font-semibold bg-white hover:bg-rose-50 text-rose-700 border border-slate-200 hover:border-rose-300 dark:bg-slate-900 dark:hover:bg-rose-950/40 dark:text-rose-300 dark:border-slate-700 transition-colors cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        <div x-show="!supported" x-cloak
             class="p-3.5 rounded-xl bg-amber-50/80 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/60 text-xs font-medium">
            Peramban atau koneksi saat ini tidak mendukung WebAuthn Passkey (memerlukan peramban modern dan koneksi HTTPS atau localhost).
        </div>

        <div x-show="supported" x-cloak
             class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <input type="text"
                   x-model="deviceName"
                   maxlength="80"
                   placeholder="Nama perangkat (mis. Laptop Windows Hello)"
                   class="flex-1 h-10 px-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-700/80 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:bg-white dark:focus:bg-slate-900 focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10 focus:outline-none transition-all">
            <button type="button"
                    @click="registerPasskey()"
                    :disabled="loading"
                    class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 dark:bg-orange-600 dark:hover:bg-orange-500 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs font-semibold shadow-sm transition-colors inline-flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                <svg x-show="!loading" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-80" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span x-text="loading ? 'Memproses...' : 'Tambah Passkey'"></span>
            </button>
        </div>
    </div>
</section>

<script>
    function sibimaPasskeyRegister() {
        const b64uToBuf = (b64u) => {
            const pad = '='.repeat((4 - (b64u.length % 4)) % 4);
            const bin = atob(b64u.replace(/-/g, '+').replace(/_/g, '/') + pad);
            return Uint8Array.from(bin, c => c.charCodeAt(0)).buffer;
        };
        const bufToB64u = (buf) => {
            const bytes = new Uint8Array(buf);
            let bin = '';
            for (let i = 0; i < bytes.length; i++) bin += String.fromCharCode(bytes[i]);
            return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        };
        const detectDeviceLabel = () => {
            const ua = navigator.userAgent || '';
            if (/Windows/i.test(ua)) return 'Windows Hello';
            if (/iPhone|iPad/i.test(ua)) return 'iPhone / iPad Passkey';
            if (/Macintosh|Mac OS/i.test(ua)) return 'Mac Touch ID';
            if (/Android/i.test(ua)) return 'Android Biometrik';
            return 'Perangkat Saya';
        };

        return {
            supported: Boolean(window.PublicKeyCredential && window.isSecureContext),
            loading: false,
            deviceName: detectDeviceLabel(),
            statusMessage: '',
            errorMessage: '',
            async registerPasskey() {
                if (!this.supported || this.loading) return;
                const cleanName = (this.deviceName || '').trim() || 'Perangkat Saya';
                this.loading = true;
                this.errorMessage = '';
                this.statusMessage = '';
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                try {
                    const optRes = await fetch('{{ route("profile.passkeys.options") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({}),
                    });
                    const options = await optRes.json();
                    if (!optRes.ok) {
                        throw new Error(options.message || 'Gagal menyiapkan pendaftaran Passkey.');
                    }

                    const publicKey = {
                        rp: options.rp,
                        user: {
                            id: b64uToBuf(options.user.id),
                            name: options.user.name,
                            displayName: options.user.displayName,
                        },
                        challenge: b64uToBuf(options.challenge),
                        pubKeyCredParams: options.pubKeyCredParams,
                        timeout: options.timeout || 60000,
                        attestation: options.attestation || 'none',
                        authenticatorSelection: options.authenticatorSelection,
                        excludeCredentials: (options.excludeCredentials || []).map(c => ({
                            type: c.type,
                            id: b64uToBuf(c.id),
                            ...(c.transports ? { transports: c.transports } : {}),
                        })),
                    };

                    const credential = await navigator.credentials.create({ publicKey });
                    if (!credential) {
                        throw new Error('Pendaftaran Passkey dibatalkan.');
                    }

                    const transports = typeof credential.response.getTransports === 'function'
                        ? credential.response.getTransports()
                        : [];

                    const storeRes = await fetch('{{ route("profile.passkeys.store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            name: cleanName,
                            clientDataJSON: bufToB64u(credential.response.clientDataJSON),
                            attestationObject: bufToB64u(credential.response.attestationObject),
                            transports,
                        }),
                    });
                    const result = await storeRes.json();
                    if (!storeRes.ok || !result.ok) {
                        throw new Error(result.message || 'Gagal menyimpan Passkey.');
                    }

                    this.statusMessage = result.message || 'Passkey berhasil didaftarkan.';
                    window.location.reload();
                } catch (err) {
                    if (err?.name === 'NotAllowedError') {
                        this.errorMessage = 'Pendaftaran Passkey dibatalkan atau waktu verifikasi habis.';
                    } else if (err?.name === 'InvalidStateError') {
                        this.errorMessage = 'Perangkat ini sudah terdaftar di akun Anda.';
                    } else {
                        this.errorMessage = err?.message || 'Gagal mendaftarkan Passkey.';
                    }
                } finally {
                    this.loading = false;
                }
            },
        };
    }
</script>
