{{-- Reusable MBKM Attendance Location Preview Modal (MapLibre GL + OpenFreeMap) --}}
@pushOnce('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.css" crossorigin="" />
    <style>
        .loc-pin-mitra {
            width: 22px; height: 22px; border-radius: 9999px;
            background: #ea580c; border: 3px solid #fff;
            box-shadow: 0 3px 10px rgba(0,0,0,.28);
        }
        .loc-pin-checkin {
            width: 18px; height: 18px; border-radius: 9999px;
            background: #2563eb; border: 3px solid #fff;
            box-shadow: 0 0 0 6px rgba(37,99,235,.22), 0 3px 10px rgba(0,0,0,.25);
        }
        .loc-pin-checkout {
            width: 16px; height: 16px; border-radius: 9999px;
            background: #059669; border: 3px solid #fff;
            box-shadow: 0 3px 10px rgba(0,0,0,.25);
        }
    </style>
@endPushOnce
@pushOnce('scripts')
    <script src="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.js" crossorigin=""></script>
@endPushOnce

<div
    x-data="{
        open: false,
        title: 'Detail Lokasi Absensi',
        subtitle: '',
        partnerName: 'Lokasi Mitra',
        partnerLat: null,
        partnerLng: null,
        partnerRadius: 200,
        checkInLat: null,
        checkInLng: null,
        checkInTime: '',
        checkInDistance: null,
        checkOutLat: null,
        checkOutLng: null,
        checkOutTime: '',
        photoUrl: '',
        mapInstance: null,
        markers: [],
        createCircle(lng, lat, radiusM, steps = 64) {
            const coords = [];
            const R = 6378137;
            const latRad = (lat * Math.PI) / 180;
            for (let i = 0; i <= steps; i++) {
                const a = (i / steps) * 2 * Math.PI;
                const dLat = (radiusM * Math.cos(a)) / R;
                const dLng = (radiusM * Math.sin(a)) / (R * Math.cos(latRad));
                coords.push([lng + (dLng * 180) / Math.PI, lat + (dLat * 180) / Math.PI]);
            }
            return { type: 'Feature', geometry: { type: 'Polygon', coordinates: [coords] } };
        },
        show(d) {
            if (!d) return;
            this.title = d.title || 'Detail Lokasi Absensi';
            this.subtitle = d.subtitle || '';
            this.partnerName = d.partnerName || 'Lokasi Mitra';
            this.partnerLat = d.partnerLat !== null && d.partnerLat !== '' ? Number(d.partnerLat) : null;
            this.partnerLng = d.partnerLng !== null && d.partnerLng !== '' ? Number(d.partnerLng) : null;
            this.partnerRadius = Number(d.partnerRadius || 200);
            this.checkInLat = d.checkInLat !== null && d.checkInLat !== '' ? Number(d.checkInLat) : null;
            this.checkInLng = d.checkInLng !== null && d.checkInLng !== '' ? Number(d.checkInLng) : null;
            this.checkInTime = d.checkInTime || '';
            this.checkInDistance = d.checkInDistance !== null && d.checkInDistance !== '' ? Number(d.checkInDistance) : null;
            this.checkOutLat = d.checkOutLat !== null && d.checkOutLat !== '' ? Number(d.checkOutLat) : null;
            this.checkOutLng = d.checkOutLng !== null && d.checkOutLng !== '' ? Number(d.checkOutLng) : null;
            this.checkOutTime = d.checkOutTime || '';
            this.photoUrl = d.photoUrl || '';
            this.open = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => setTimeout(() => this.renderMap(), 80));
        },
        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
            if (this.mapInstance) {
                this.mapInstance.remove();
                this.mapInstance = null;
            }
            this.markers = [];
        },
        renderMap() {
            const el = this.$refs.locMap;
            if (!el || typeof maplibregl === 'undefined') return;
            if (this.mapInstance) {
                this.mapInstance.remove();
                this.mapInstance = null;
            }
            const centerLat = this.checkInLat ?? this.partnerLat ?? -6.5715;
            const centerLng = this.checkInLng ?? this.partnerLng ?? 107.7587;

            this.mapInstance = new maplibregl.Map({
                container: el,
                style: 'https://tiles.openfreemap.org/styles/liberty',
                center: [centerLng, centerLat],
                zoom: 16,
            });
            this.mapInstance.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-right');

            const bounds = new maplibregl.LngLatBounds();
            let hasPoint = false;

            if (this.partnerLat !== null && this.partnerLng !== null) {
                const mEl = document.createElement('div');
                mEl.className = 'loc-pin-mitra';
                new maplibregl.Marker({ element: mEl })
                    .setLngLat([this.partnerLng, this.partnerLat])
                    .setPopup(new maplibregl.Popup({ offset: 14 }).setText(this.partnerName + ' (Radius ' + this.partnerRadius + ' m)'))
                    .addTo(this.mapInstance);
                bounds.extend([this.partnerLng, this.partnerLat]);
                hasPoint = true;
            }
            if (this.checkInLat !== null && this.checkInLng !== null) {
                const cEl = document.createElement('div');
                cEl.className = 'loc-pin-checkin';
                new maplibregl.Marker({ element: cEl })
                    .setLngLat([this.checkInLng, this.checkInLat])
                    .setPopup(new maplibregl.Popup({ offset: 14 }).setText('Absen Masuk ' + (this.checkInTime ? 'pukul ' + this.checkInTime : '')))
                    .addTo(this.mapInstance);
                bounds.extend([this.checkInLng, this.checkInLat]);
                hasPoint = true;
            }
            if (this.checkOutLat !== null && this.checkOutLng !== null) {
                const oEl = document.createElement('div');
                oEl.className = 'loc-pin-checkout';
                new maplibregl.Marker({ element: oEl })
                    .setLngLat([this.checkOutLng, this.checkOutLat])
                    .setPopup(new maplibregl.Popup({ offset: 14 }).setText('Absen Pulang ' + (this.checkOutTime ? 'pukul ' + this.checkOutTime : '')))
                    .addTo(this.mapInstance);
                bounds.extend([this.checkOutLng, this.checkOutLat]);
                hasPoint = true;
            }

            this.mapInstance.on('load', () => {
                if (this.partnerLat !== null && this.partnerLng !== null) {
                    this.mapInstance.addSource('geofence-area', {
                        type: 'geojson',
                        data: this.createCircle(this.partnerLng, this.partnerLat, this.partnerRadius),
                    });
                    this.mapInstance.addLayer({
                        id: 'geofence-fill',
                        type: 'fill',
                        source: 'geofence-area',
                        paint: { 'fill-color': '#ea580c', 'fill-opacity': 0.14 },
                    });
                    this.mapInstance.addLayer({
                        id: 'geofence-line',
                        type: 'line',
                        source: 'geofence-area',
                        paint: { 'line-color': '#ea580c', 'line-width': 2 },
                    });
                }

                if (this.partnerLat !== null && this.partnerLng !== null && this.checkInLat !== null && this.checkInLng !== null) {
                    this.mapInstance.addSource('distance-line', {
                        type: 'geojson',
                        data: {
                            type: 'Feature',
                            geometry: {
                                type: 'LineString',
                                coordinates: [[this.partnerLng, this.partnerLat], [this.checkInLng, this.checkInLat]],
                            },
                        },
                    });
                    this.mapInstance.addLayer({
                        id: 'distance-line-layer',
                        type: 'line',
                        source: 'distance-line',
                        paint: { 'line-color': '#2563eb', 'line-width': 2, 'line-dasharray': [2, 2] },
                    });
                }

                if (hasPoint) {
                    this.mapInstance.fitBounds(bounds, { padding: 70, maxZoom: 17, duration: 300 });
                }
            });
        },
        gmapsUrl() {
            const lat = this.checkInLat ?? this.partnerLat;
            const lng = this.checkInLng ?? this.partnerLng;
            if (lat === null || lng === null) return '#';
            return 'https://www.google.com/maps?q=' + lat + ',' + lng;
        },
        openPhoto() {
            if (!this.photoUrl) return;
            const detail = { url: this.photoUrl, title: this.title, subtitle: this.subtitle };
            this.close();
            this.$dispatch('open-photo-preview', detail);
        }
    }"
    x-on:open-location-preview.window="show($event.detail)"
    x-on:keydown.escape.window="if (open) close()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[80] flex items-center justify-center p-4 sm:p-6"
    role="dialog"
    aria-modal="true"
    aria-label="Detail Lokasi Absensi"
>
    <div x-show="open" @click="close()" class="absolute inset-0 bg-slate-950/75 backdrop-blur-sm"></div>

    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        class="relative z-10 w-full max-w-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[92vh]"
    >
        {{-- Header --}}
        <div class="px-5 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100 truncate" x-text="title"></h3>
                <p x-show="subtitle" class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5" x-text="subtitle"></p>
            </div>
            <button type="button" @click="close()" aria-label="Tutup preview lokasi"
                    class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 dark:hover:text-white dark:hover:bg-slate-800 flex items-center justify-center cursor-pointer shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        {{-- Legend & Status Bar --}}
        <div class="px-5 py-2.5 bg-slate-50/70 dark:bg-slate-800/40 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <div class="flex flex-wrap items-center gap-3 text-slate-600 dark:text-slate-300 font-semibold">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-orange-600"></span>Lokasi Mitra</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>Absen Masuk</span>
                <template x-if="checkOutLat !== null && checkOutLng !== null">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>Absen Pulang</span>
                </template>
            </div>

            <template x-if="checkInDistance !== null">
                <span :class="checkInDistance <= partnerRadius
                        ? 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60'
                        : 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60'"
                      class="px-2 py-0.5 rounded-full border font-bold tabular-nums"
                      x-text="(checkInDistance <= partnerRadius ? 'Dalam Radius · ' : 'Di Luar Radius · ') + checkInDistance.toLocaleString('id-ID') + ' m (Batas ' + partnerRadius + ' m)'">
                </span>
            </template>
        </div>

        {{-- Interactive Map --}}
        <div x-ref="locMap" class="w-full h-[360px] sm:h-[420px] bg-slate-100 dark:bg-slate-800"></div>

        {{-- Footer --}}
        <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400"
                  x-text="checkInLat !== null ? ('GPS Masuk: ' + checkInLat.toFixed(6) + ', ' + checkInLng.toFixed(6)) : 'Koordinat GPS tidak tersedia'">
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <template x-if="photoUrl">
                    <button type="button" @click="openPhoto()"
                            class="h-8 px-3 rounded-lg bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        <span>Lihat Foto</span>
                    </button>
                </template>
                <a :href="gmapsUrl()" target="_blank" rel="noopener noreferrer"
                   class="h-8 px-3 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                    <span>Buka Google Maps</span>
                </a>
            </div>
        </div>
    </div>
</div>
