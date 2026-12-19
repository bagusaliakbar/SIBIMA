@php
    $primary = $dashboardData['primary'] ?? null;
    $todayAttendance = $dashboardData['today_attendance'] ?? null;
    $attendanceSummary = $dashboardData['attendance_summary'] ?? ['present' => 0, 'total' => 0];
    $approvedLogbooks = (int) ($dashboardData['approved_logbooks'] ?? 0);
    $recentLogbooks = $dashboardData['recent_logbooks'] ?? collect();
@endphp

@if($primary)
    @php
        $pBadge = $primary->status_badge;
        $start = $primary->start_date->copy()->startOfDay();
        $end = $primary->end_date->copy()->startOfDay();
        $today = now()->startOfDay();
        $totalDays = max(1, (int) $start->diffInDays($end, false));
        $elapsedDays = (int) $start->diffInDays($today, false);
        $clampedDays = max(0, min($totalDays, $elapsedDays));
        $timePercent = (int) round(($clampedDays / $totalDays) * 100);
        $currentWeek = $elapsedDays < 0 ? 0 : min(52, (int) floor($elapsedDays / 7) + 1);

        $luaranItems = [
            ['label' => 'Laporan Akhir MBKM Final', 'done' => ! empty($primary->final_report_path)],
            ['label' => 'Video Dokumentasi', 'done' => ! empty($primary->video_doc_url)],
            ['label' => 'Foto Dokumentasi', 'done' => ! empty($primary->photo_doc_url)],
            ['label' => 'Sertifikat MBKM', 'done' => ! empty($primary->certificate_path)],
        ];
        if ($primary->program_type === 'studi_independen') {
            $luaranItems[] = ['label' => 'Aplikasi / Prototype', 'done' => ! empty($primary->prototype_url)];
        }
        $luaranItems[] = ['label' => 'Nilai Pembimbing Lapangan', 'done' => ! empty($primary->field_score_doc_url)];
        $luaranDoneCount = collect($luaranItems)->where('done', true)->count();
        $luaranTotalCount = count($luaranItems);
    @endphp

    {{-- Top Hero Card: Active Program & Duration Progress --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div class="space-y-2 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60">
                        {{ $primary->program_label }}
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                        {{ $primary->academicPeriod?->name ?? '-' }}
                    </span>
                    <x-status-badge :type="$pBadge['type']" :label="$pBadge['label']" />
                </div>

                <h2 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    {{ $primary->activity_title }}
                </h2>

                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-x-2.5 gap-y-1">
                    <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-slate-200">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                        {{ $primary->partner_name }}{{ $primary->partner_location ? ' · ' . $primary->partner_location : '' }}
                    </span>
                    <span>&middot;</span>
                    <span>{{ $primary->start_date->format('d M Y') }} &ndash; {{ $primary->end_date->format('d M Y') }}</span>
                </p>
            </div>

            {{-- Right-Aligned Action Cluster --}}
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('mbkm.registrations.show', $primary) }}"
                   class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    <span>Buka Workspace &amp; Logbook</span>
                </a>
                <a href="{{ route('mbkm.registrations.logbook-pdf', $primary) }}" target="_blank"
                   class="h-10 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                    <span>Cetak Logbook (PDF)</span>
                </a>
            </div>
        </div>

        {{-- Sleek Execution Period Progress Bar --}}
        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="font-semibold text-slate-700 dark:text-slate-200">
                    Masa Pelaksanaan
                    @if($currentWeek > 0)
                        <span class="text-slate-500 dark:text-slate-400 font-normal">&middot; Minggu ke-{{ $currentWeek }}</span>
                    @endif
                </span>
                <span class="font-bold text-slate-800 dark:text-slate-100 tabular-nums">{{ $timePercent }}%</span>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-orange-600 transition-all" style="width: {{ $timePercent }}%"></div>
            </div>
        </div>
    </section>

    {{-- Absensi Harian MBKM (Dual-Mode: Geofence / Fleksibel) --}}
    @if(in_array($primary->status, [\App\Models\MbkmRegistration::STATUS_APPROVED, \App\Models\MbkmRegistration::STATUS_COMPLETED], true))
        @php
            $usesGeofence = $primary->usesGeofenceAttendance();
            $hasPartnerCoords = $primary->partner && $primary->partner->hasGeofence();
            $showAttendanceMap = !$todayAttendance || ($todayAttendance->check_in_at && !$todayAttendance->check_out_at);
        @endphp
        @push('styles')
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.css" crossorigin="" />
            <style>
                #mbkmAttendanceMap { z-index: 10; }
                .mbkm-pulse-dot {
                    width: 16px;
                    height: 16px;
                    border-radius: 9999px;
                    background: #2563eb;
                    border: 3px solid #ffffff;
                    box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.55);
                    animation: mbkmPulseRing 2s infinite;
                }
                @keyframes mbkmPulseRing {
                    0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.55); }
                    70% { box-shadow: 0 0 0 12px rgba(37, 99, 235, 0); }
                    100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
                }
                .mbkm-partner-pin {
                    width: 24px;
                    height: 24px;
                    border-radius: 9999px;
                    background: #ea580c;
                    border: 3px solid #ffffff;
                    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.25);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
            </style>
        @endpush
        @push('scripts')
            <script src="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.js" crossorigin=""></script>
        @endpush
        <script>
            window.mbkmAttendanceWidget = function () {
                const cfg = {
                    usesGeofence: @json((bool) $usesGeofence),
                    hasPartnerCoords: @json((bool) $hasPartnerCoords),
                    partnerName: @json($primary->partner?->name ?? $primary->partner_name ?? 'Lokasi Mitra'),
                    partnerLat: @json($hasPartnerCoords ? (float) $primary->partner->latitude : null),
                    partnerLng: @json($hasPartnerCoords ? (float) $primary->partner->longitude : null),
                    partnerRadius: @json($hasPartnerCoords ? (int) ($primary->partner->geofence_radius_m ?? 200) : 200),
                    showMap: @json((bool) $showAttendanceMap),
                };

                return {
                    status: 'present',
                    lat: '',
                    lng: '',
                    accuracy: null,
                    distanceMeters: null,
                    partnerRadius: cfg.partnerRadius,
                    gpsStatus: 'Mengambil lokasi GPS...',
                    gpsLoading: false,
                    photoData: '',
                    photoPreview: '',
                    photoError: '',
                    createLogbook: true,
                    mapInstance: null,
                    userMarker: null,
                    partnerMarker: null,
                    mapStyle: 'liberty',
                    mapPitch: 0,
                    mapLoaded: false,
                    mapRetryCount: 0,
                    init() {
                        this.fetchGps();
                        if (cfg.showMap) {
                            this.$nextTick(() => this.initMap());
                        }
                    },
                    createCircleGeoJSON(centerLng, centerLat, radiusMeters, steps = 64) {
                        const coords = [];
                        const earthRadius = 6378137;
                        const latRad = (centerLat * Math.PI) / 180;
                        for (let i = 0; i <= steps; i++) {
                            const angle = (i / steps) * 2 * Math.PI;
                            const dLat = (radiusMeters * Math.cos(angle)) / earthRadius;
                            const dLng = (radiusMeters * Math.sin(angle)) / (earthRadius * Math.cos(latRad));
                            coords.push([centerLng + (dLng * 180) / Math.PI, centerLat + (dLat * 180) / Math.PI]);
                        }
                        return {
                            type: 'Feature',
                            geometry: { type: 'Polygon', coordinates: [coords] },
                        };
                    },
                    addGeofenceLayers() {
                        if (!this.mapInstance || !cfg.hasPartnerCoords) return;
                        if (this.mapInstance.getSource('partner-geofence')) return;
                        this.mapInstance.addSource('partner-geofence', {
                            type: 'geojson',
                            data: this.createCircleGeoJSON(cfg.partnerLng, cfg.partnerLat, cfg.partnerRadius),
                        });
                        this.mapInstance.addLayer({
                            id: 'partner-geofence-fill',
                            type: 'fill',
                            source: 'partner-geofence',
                            paint: { 'fill-color': '#ea580c', 'fill-opacity': 0.16 },
                        });
                        this.mapInstance.addLayer({
                            id: 'partner-geofence-line',
                            type: 'line',
                            source: 'partner-geofence',
                            paint: { 'line-color': '#ea580c', 'line-width': 2 },
                        });
                    },
                    initMap() {
                        if (!cfg.showMap) return;
                        const mapEl = document.getElementById('mbkmAttendanceMap');
                        if (!mapEl) return;

                        if (typeof maplibregl === 'undefined') {
                            if (this.mapRetryCount < 25) {
                                this.mapRetryCount++;
                                setTimeout(() => this.initMap(), 150);
                            }
                            return;
                        }

                        if (!this.mapInstance) {
                            const centerLat = cfg.hasPartnerCoords ? cfg.partnerLat : -6.5715;
                            const centerLng = cfg.hasPartnerCoords ? cfg.partnerLng : 107.7587;
                            this.mapInstance = new maplibregl.Map({
                                container: 'mbkmAttendanceMap',
                                style: 'https://tiles.openfreemap.org/styles/' + this.mapStyle,
                                center: [centerLng, centerLat],
                                zoom: cfg.hasPartnerCoords ? 16 : 13,
                                pitch: this.mapPitch,
                            });
                            this.mapInstance.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'bottom-right');

                            if (cfg.hasPartnerCoords) {
                                const partnerEl = document.createElement('div');
                                partnerEl.className = 'mbkm-partner-pin';
                                partnerEl.innerHTML = '<span style="width:8px;height:8px;border-radius:9999px;background:#ffffff;display:block;"></span>';
                                this.partnerMarker = new maplibregl.Marker({ element: partnerEl })
                                    .setLngLat([cfg.partnerLng, cfg.partnerLat])
                                    .setPopup(new maplibregl.Popup({ offset: 18 }).setText(cfg.partnerName))
                                    .addTo(this.mapInstance);
                            }

                            this.mapInstance.on('load', () => {
                                this.mapLoaded = true;
                                this.addGeofenceLayers();
                                this.fitMapView();
                            });

                            this.mapInstance.on('style.load', () => {
                                this.addGeofenceLayers();
                            });

                            setTimeout(() => {
                                if (this.mapInstance) this.mapInstance.resize();
                            }, 150);
                        }

                        if (this.lat && this.lng) {
                            this.updateUserOnMap();
                        }
                    },
                    calcDistance(lat1, lon1, lat2, lon2) {
                        const toRad = (deg) => (deg * Math.PI) / 180;
                        const R = 6371000;
                        const dLat = toRad(lat2 - lat1);
                        const dLon = toRad(lon2 - lon1);
                        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
                            + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2))
                            * Math.sin(dLon / 2) * Math.sin(dLon / 2);
                        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                        return Math.round(R * c);
                    },
                    updateUserOnMap() {
                        const uLat = parseFloat(this.lat);
                        const uLng = parseFloat(this.lng);
                        if (Number.isNaN(uLat) || Number.isNaN(uLng)) return;

                        if (cfg.hasPartnerCoords) {
                            this.distanceMeters = this.calcDistance(uLat, uLng, cfg.partnerLat, cfg.partnerLng);
                        }

                        if (!this.mapInstance) {
                            this.initMap();
                            if (!this.mapInstance) return;
                        }

                        if (this.userMarker) {
                            this.userMarker.setLngLat([uLng, uLat]);
                        } else {
                            const userEl = document.createElement('div');
                            userEl.className = 'mbkm-pulse-dot';
                            this.userMarker = new maplibregl.Marker({ element: userEl })
                                .setLngLat([uLng, uLat])
                                .setPopup(new maplibregl.Popup({ offset: 14 }).setText('Posisi GPS Anda'))
                                .addTo(this.mapInstance);
                        }

                        this.fitMapView();
                    },
                    changeMapStyle(style) {
                        this.mapStyle = style;
                        if (this.mapInstance) {
                            this.mapInstance.setStyle('https://tiles.openfreemap.org/styles/' + style);
                        }
                    },
                    toggleMapPitch() {
                        this.mapPitch = this.mapPitch === 0 ? 50 : 0;
                        if (this.mapInstance) {
                            this.mapInstance.easeTo({ pitch: this.mapPitch, duration: 500 });
                        }
                    },
                    fitMapView() {
                        if (!this.mapInstance) return;
                        const uLat = parseFloat(this.lat);
                        const uLng = parseFloat(this.lng);
                        const hasUser = !Number.isNaN(uLat) && !Number.isNaN(uLng) && !!this.userMarker;

                        if (hasUser && cfg.hasPartnerCoords) {
                            const bounds = new maplibregl.LngLatBounds();
                            bounds.extend([uLng, uLat]);
                            bounds.extend([cfg.partnerLng, cfg.partnerLat]);
                            this.mapInstance.fitBounds(bounds, { padding: 50, maxZoom: 17, duration: 600 });
                        } else if (hasUser) {
                            this.mapInstance.easeTo({ center: [uLng, uLat], zoom: 16, duration: 600 });
                        } else if (cfg.hasPartnerCoords) {
                            this.mapInstance.easeTo({ center: [cfg.partnerLng, cfg.partnerLat], zoom: 16, duration: 600 });
                        }
                    },
                    fetchGps() {
                        if (!navigator.geolocation) {
                            this.gpsStatus = 'Browser tidak mendukung GPS.';
                            return;
                        }
                        this.gpsLoading = true;
                        this.gpsStatus = 'Mendeteksi koordinat GPS...';
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                this.lat = pos.coords.latitude.toFixed(7);
                                this.lng = pos.coords.longitude.toFixed(7);
                                this.accuracy = pos.coords.accuracy || null;
                                this.gpsStatus = 'GPS Terdeteksi (' + this.lat + ', ' + this.lng + ')';
                                this.gpsLoading = false;
                                this.updateUserOnMap();
                            },
                            () => {
                                this.gpsStatus = 'Izin lokasi ditolak / GPS tidak aktif.';
                                this.gpsLoading = false;
                            },
                            { enableHighAccuracy: true, timeout: 10000 }
                        );
                    },
                    compressPhoto(e) {
                        const file = e.target.files[0];
                        if (!file) return;
                        const reader = new FileReader();
                        reader.onload = (ev) => {
                            const img = new Image();
                            img.onload = () => {
                                const maxW = 720;
                                const scale = img.width > maxW ? (maxW / img.width) : 1;
                                const canvas = document.createElement('canvas');
                                canvas.width = Math.round(img.width * scale);
                                canvas.height = Math.round(img.height * scale);
                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                                const compressed = canvas.toDataURL('image/jpeg', 0.72);
                                this.photoData = compressed;
                                this.photoPreview = compressed;
                                this.photoError = '';
                            };
                            img.src = ev.target.result;
                        };
                        reader.readAsDataURL(file);
                        e.target.value = '';
                    },
                    clearPhoto() {
                        this.photoData = '';
                        this.photoPreview = '';
                    },
                };
            };
        </script>
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4"
                 x-data="window.mbkmAttendanceWidget()">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-slate-100">
                            {{ $usesGeofence ? 'Absensi Harian MBKM' : 'Sesi Kegiatan & Kehadiran MBKM' }}
                        </h3>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ now()->translatedFormat('l, d F Y') }} &middot; Total hadir: <strong class="tabular-nums">{{ $attendanceSummary['present'] }}</strong> hari
                    </p>
                </div>

                <a href="{{ route('mbkm.registrations.attendance-pdf', $primary) }}" target="_blank"
                   class="h-9 px-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                    <span>Cetak Daftar Hadir (PDF)</span>
                </a>
            </div>

            @if($showAttendanceMap)
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden bg-slate-50/60 dark:bg-slate-800/40">
                    <div class="px-3 py-2 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <div class="flex flex-wrap items-center gap-3 text-slate-600 dark:text-slate-300">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 inline-block"></span>
                                <span>Posisi Anda</span>
                            </span>
                            @if($hasPartnerCoords)
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-orange-500 inline-block"></span>
                                    <span>Area Mitra ({{ $primary->partner->name }}, {{ $primary->partner->geofence_radius_m ?? 200 }} m)</span>
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @if($hasPartnerCoords)
                                <span x-show="distanceMeters !== null" x-cloak
                                      :class="distanceMeters <= partnerRadius
                                          ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'
                                          : 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'"
                                      class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border"
                                      x-text="distanceMeters <= partnerRadius ? ('Dalam Radius (' + distanceMeters + ' m)') : ('Di Luar Radius (' + distanceMeters + ' m)')">
                                </span>
                            @endif
                            <select x-model="mapStyle" @change="changeMapStyle($event.target.value)"
                                    class="h-7 py-0 pl-2.5 pr-7 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] leading-tight font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <option value="liberty">Style: Liberty (3D)</option>
                                <option value="bright">Style: Bright</option>
                                <option value="positron">Style: Positron</option>
                            </select>
                            <button type="button" @click="toggleMapPitch()"
                                    class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold cursor-pointer"
                                    x-text="mapPitch === 0 ? '3D Tilt' : '2D Datar'">
                            </button>
                            <button type="button" @click="fitMapView()"
                                    class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold cursor-pointer">
                                Pusatkan
                            </button>
                        </div>
                    </div>
                    <div id="mbkmAttendanceMap" class="w-full h-56 sm:h-64"></div>
                </div>
            @endif

            @if(!$todayAttendance)
                <form action="{{ route('mbkm.attendance.check-in', $primary) }}" method="POST" enctype="multipart/form-data" class="space-y-4"
                      @submit="if ((status === 'present' || status === 'wfh') && !photoData) { $event.preventDefault(); photoError = 'Foto kehadiran wajib diunggah (buka kamera atau pilih galeri).'; }">
                    @csrf
                    <input type="hidden" name="latitude" :value="lat">
                    <input type="hidden" name="longitude" :value="lng">
                    <input type="hidden" name="photo_data" :value="photoData">

                    @php
                        $attendanceStatuses = $usesGeofence
                            ? [
                                \App\Models\MbkmAttendance::STATUS_PRESENT => 'Hadir',
                                \App\Models\MbkmAttendance::STATUS_WFH => 'WFH / Dinas Luar',
                                \App\Models\MbkmAttendance::STATUS_PERMISSION => 'Izin',
                                \App\Models\MbkmAttendance::STATUS_SICK => 'Sakit',
                            ]
                            : [
                                \App\Models\MbkmAttendance::STATUS_PRESENT => 'Aktif Berkegiatan',
                                \App\Models\MbkmAttendance::STATUS_WFH => 'Lapangan / Daring',
                                \App\Models\MbkmAttendance::STATUS_PERMISSION => 'Izin',
                                \App\Models\MbkmAttendance::STATUS_SICK => 'Sakit',
                            ];
                    @endphp
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($attendanceStatuses as $stKey => $stLabel)
                            <label :class="status === '{{ $stKey }}' ? 'border-orange-500 bg-orange-50/70 dark:bg-orange-950/30 ring-1 ring-orange-500' : 'border-slate-200 dark:border-slate-700'"
                                   class="flex items-center gap-2 p-2.5 rounded-xl border cursor-pointer text-xs font-semibold">
                                <input type="radio" name="status" value="{{ $stKey }}" x-model="status" class="text-orange-600 focus:ring-orange-500">
                                <span>{{ $stLabel }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-300 truncate" x-text="gpsStatus"></span>
                            <button type="button" @click="fetchGps()" class="h-7 px-2.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold shrink-0 cursor-pointer">
                                Refresh GPS
                            </button>
                        </div>

                        <div x-show="status === 'present' || status === 'wfh'"
                             :class="photoError ? 'border-rose-400 dark:border-rose-700 bg-rose-50/40 dark:bg-rose-950/20' : 'border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40'"
                             class="p-3 rounded-xl border space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-semibold text-slate-700 dark:text-slate-200">
                                        Foto <span class="text-rose-600">*</span>
                                    </span>
                                    <label class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="file" accept="image/*" capture="user" @change="compressPhoto($event)" class="hidden">
                                        <svg class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                        <span>Buka Kamera</span>
                                    </label>
                                    <label class="h-7 px-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="file" accept="image/*" @change="compressPhoto($event)" class="hidden">
                                        <svg class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                        <span>Pilih Galeri</span>
                                    </label>
                                </div>
                                <div x-show="photoPreview" x-cloak class="inline-flex items-center gap-2">
                                    <img :src="photoPreview" alt="Preview foto absensi" class="w-7 h-7 rounded-lg object-cover border border-slate-200 dark:border-slate-700">
                                    <span class="text-emerald-600 dark:text-emerald-400 text-[11px] font-semibold">Foto siap</span>
                                    <button type="button" @click="clearPhoto()" class="text-rose-600 dark:text-rose-400 hover:underline text-[11px] font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                            <p x-show="photoError" x-cloak class="text-[11px] font-semibold text-rose-600 dark:text-rose-400" x-text="photoError"></p>
                            @error('photo_data')
                                <p class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="status === 'permission' || status === 'sick'" x-cloak class="p-3 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700">
                            <label class="block text-[11px] font-semibold mb-1">Bukti Surat Izin / Dokter (Opsional)</label>
                            <input type="file" name="proof_file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="text-[11px] w-full">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="location_note"
                               placeholder="{{ $usesGeofence ? 'Keterangan lokasi (cth: Kantor DPMPTSP / Rumah / Coworking)' : 'Lokasi kegiatan (cth: Rumah / Kampus / Coworking / Lokasi Usaha)' }}"
                               class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                        <input type="text" name="notes" placeholder="{{ $usesGeofence ? 'Catatan singkat kehadiran / alasan izin...' : 'Rencana kegiatan hari ini / alasan izin...' }}"
                               class="h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                    </div>

                    <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                        {{ $usesGeofence ? 'Catat Absen Masuk' : 'Mulai Sesi Kegiatan' }}
                    </button>
                </form>
            @elseif($todayAttendance->check_in_at && ! $todayAttendance->check_out_at)
                <form action="{{ route('mbkm.attendance.check-out', $primary) }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="hidden" name="latitude" :value="lat">
                    <input type="hidden" name="longitude" :value="lng">
                    <input type="hidden" name="photo_data" :value="photoData">

                    <div class="p-3.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <strong class="text-emerald-800 dark:text-emerald-300">
                                {{ $usesGeofence ? 'Sudah Absen Masuk pukul ' : 'Sesi kegiatan dimulai pukul ' }}{{ $todayAttendance->check_in_at->format('H:i') }}
                            </strong>
                            @if($todayAttendance->check_in_distance_m !== null)
                                <span class="text-emerald-700 dark:text-emerald-400">&middot; Jarak {{ number_format($todayAttendance->check_in_distance_m) }} m dari lokasi mitra</span>
                            @endif
                        </div>
                        <x-status-badge :type="$todayAttendance->verification_badge['type']" :label="$todayAttendance->verification_badge['label']" />
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                        <input type="checkbox" name="create_logbook" value="1" x-model="createLogbook" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <span>{{ $usesGeofence ? 'Sekalian simpan sebagai entri Logbook hari ini (jam masuk & pulang otomatis terisi)' : 'Sekalian simpan sebagai entri Logbook hari ini (jam mulai & selesai otomatis terisi)' }}</span>
                    </label>

                    <textarea x-show="createLogbook" name="activity_summary" rows="2" placeholder="Tuliskan ringkasan kegiatan hari ini untuk Logbook..."
                              class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs p-3"></textarea>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">
                            {{ $usesGeofence ? 'Absen Pulang Sekarang' : 'Selesai Kegiatan Sekarang' }}
                        </button>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400" x-text="gpsStatus"></span>
                    </div>
                </form>
            @else
                <div class="p-3.5 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-bold text-slate-800 dark:text-slate-100">
                            {{ $usesGeofence ? 'Absensi hari ini selesai' : 'Sesi kegiatan hari ini selesai' }} ({{ $todayAttendance->status_badge['label'] }})
                        </span>
                        @if($todayAttendance->check_in_at && $todayAttendance->check_out_at)
                            <span class="text-slate-500 dark:text-slate-400">
                                &middot; {{ $usesGeofence ? 'Masuk' : 'Mulai' }} {{ $todayAttendance->check_in_at->format('H:i') }} &ndash; {{ $usesGeofence ? 'Pulang' : 'Selesai' }} {{ $todayAttendance->check_out_at->format('H:i') }}
                                ({{ number_format((float) $todayAttendance->work_hours, 2) }} jam)
                            </span>
                        @endif
                    </div>
                    <x-status-badge :type="$todayAttendance->verification_badge['type']" :label="$todayAttendance->verification_badge['label']" />
                </div>
            @endif
        </section>
    @endif

    {{-- Connected 4-Metric Horizontal Strip --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-5 lg:divide-x lg:divide-slate-200 dark:lg:divide-slate-800">
            <div class="flex items-start gap-3 lg:pr-4">
                <span class="w-9 h-9 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <div>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Total Jam Logbook</p>
                    <p class="text-xl font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ number_format((float) ($primary->total_hours ?? 0), 1) }} <span class="text-xs font-normal text-slate-500">jam</span></p>
                </div>
            </div>

            <div class="flex items-start gap-3 lg:px-4">
                <span class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
                <div>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Logbook Disetujui</p>
                    <p class="text-xl font-bold text-blue-600 dark:text-blue-400 tabular-nums mt-0.5">{{ $approvedLogbooks }} <span class="text-xs font-normal text-slate-500">/ {{ (int) ($primary->logbooks_count ?? 0) }} entri</span></p>
                </div>
            </div>

            <div class="flex items-start gap-3 lg:px-4">
                <span class="w-9 h-9 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                </span>
                <div>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Konversi SKS</p>
                    <p class="text-xl font-bold text-slate-800 dark:text-slate-100 tabular-nums mt-0.5">{{ (int) ($primary->total_sks ?? 0) }} <span class="text-xs font-normal text-slate-500">SKS diakui</span></p>
                </div>
            </div>

            <div class="flex items-start gap-3 lg:pl-4">
                <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" /></svg>
                </span>
                <div>
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Nilai Akhir</p>
                    <p class="text-xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums mt-0.5">
                        @if($primary->final_score !== null)
                            {{ number_format($primary->final_score, 1) }} ({{ $primary->final_grade }})
                        @else
                            -
                        @endif
                    </p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">P1: {{ $primary->supervisor_score ?? '-' }} &middot; P2: {{ $primary->mitra_score ?? '-' }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Bottom 12-Col Bento: Tim Pembimbing & Checklist Luaran (5) + Aktivitas Logbook Terbaru (7) --}}
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        {{-- Left (5 cols) --}}
        <div class="lg:col-span-5 space-y-5">
            {{-- Tim Pembimbing --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Tim Pembimbing</h3>
                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">P1 &amp; P2</span>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    <div class="py-3 first:pt-0 flex items-center gap-3">
                        <span class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-bold flex items-center justify-center shrink-0">P1</span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pembimbing 1 (Dosen Prodi)</p>
                            <p class="font-semibold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $primary->supervisor?->name ?? 'Belum ditetapkan' }}</p>
                        </div>
                    </div>
                    <div class="py-3 last:pb-0 flex items-center gap-3">
                        <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 text-[11px] font-bold flex items-center justify-center shrink-0">P2</span>
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Pembimbing 2 (Dosen/Mitra)</p>
                            <p class="font-semibold text-slate-800 dark:text-slate-100 truncate mt-0.5">{{ $primary->second_supervisor_name !== '-' ? $primary->second_supervisor_name : 'Belum ditetapkan' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Checklist Luaran Akhir --}}
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">Checklist Luaran Akhir</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Tautan Google Drive dokumen luaran MBKM</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums {{ $luaranDoneCount === $luaranTotalCount ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60' : 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700' }}">
                        {{ $luaranDoneCount }}/{{ $luaranTotalCount }}
                    </span>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                    @foreach($luaranItems as $item)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <span class="{{ $item['done'] ? 'text-slate-800 dark:text-slate-100 font-medium' : 'text-slate-500 dark:text-slate-400' }}">{{ $item['label'] }}</span>
                            @if($item['done'])
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                    Terisi
                                </span>
                            @else
                                <span class="text-[11px] text-slate-400 shrink-0">Belum</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="pt-1">
                    <a href="{{ route('mbkm.registrations.show', $primary) }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400">
                        Lengkapi Dokumen &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- Right: Aktivitas Logbook Terbaru (7 cols) --}}
        <div class="lg:col-span-7 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 sm:p-6 shadow-sm flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-100">Aktivitas Logbook Terbaru</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">5 catatan kegiatan harian terakhir yang Anda kirimkan.</p>
                    </div>
                    <a href="{{ route('mbkm.students.index') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400 shrink-0">
                        Lihat Semua Kegiatan &rarr;
                    </a>
                </div>

                @if($recentLogbooks->isNotEmpty())
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($recentLogbooks as $log)
                            @php
                                $logType = match ($log->status) {
                                    \App\Models\MbkmLogbook::STATUS_APPROVED => 'emerald',
                                    \App\Models\MbkmLogbook::STATUS_REVISION => 'rose',
                                    default => 'amber',
                                };
                                $logLabel = match ($log->status) {
                                    \App\Models\MbkmLogbook::STATUS_APPROVED => 'Disetujui',
                                    \App\Models\MbkmLogbook::STATUS_REVISION => 'Revisi',
                                    default => 'Menunggu',
                                };
                            @endphp
                            <div class="py-3.5 first:pt-0 last:pb-0 flex items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ $log->log_date?->format('d M Y') }}</span>
                                        @if($log->start_time && $log->end_time)
                                            <span class="px-2 py-0.5 rounded bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60 text-[11px] font-semibold tabular-nums">{{ $log->start_time }} &ndash; {{ $log->end_time }}</span>
                                        @endif
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ number_format((float) $log->hours, 1) }} jam</span>
                                    </div>
                                    <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2">{{ $log->activity_summary }}</p>
                                </div>
                                <x-status-badge :type="$logType" :label="$logLabel" />
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="py-12 text-center rounded-xl bg-slate-50/60 dark:bg-slate-800/40 border border-dashed border-slate-200 dark:border-slate-700 space-y-2">
                        <p class="text-xs font-semibold text-slate-700 dark:text-slate-200">Belum ada catatan logbook kegiatan.</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Klik tombol <strong>Buka Workspace &amp; Logbook</strong> untuk mulai mengisi logbook harian.</p>
                    </div>
                @endif
            </div>
        </div>
    </section>
@else
    {{-- Clean Onboarding Card When Student Has No Registration Yet --}}
    <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 sm:p-8 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="space-y-2 max-w-xl">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60">
                    Workspace Mahasiswa MBKM
                </span>
                <h2 class="text-lg sm:text-xl font-bold text-slate-800 dark:text-slate-100">Belum Ada Program MBKM / Praktik Kerja Aktif</h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Ajukan pendaftaran 8 BKP MBKM atau Kerja Praktik untuk mulai mengisi logbook harian, bimbingan dengan Pembimbing 1 &amp; Pembimbing 2, serta mengajukan konversi SKS.
                </p>
            </div>
            <a href="{{ route('mbkm.create') }}"
               class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 shrink-0 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                <span>Ajukan Program MBKM</span>
            </a>
        </div>
    </section>
@endif
