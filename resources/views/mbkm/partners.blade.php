<x-app-layout>
    @push('styles')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.css" crossorigin="" />
        <style>
            #partnerGeofenceMap { z-index: 10; }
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
                cursor: grab;
            }
        </style>
    @endpush

    <x-slot name="header">
        <div class="w-full flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <x-breadcrumb :items="[
                    ['label' => 'Portal Modul', 'route' => route('portal.index')],
                    ['label' => 'MBKM & Praktik Kerja', 'route' => route('mbkm.index')],
                    ['label' => 'Data Mitra & MoU', 'route' => null],
                ]" />
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">
                    Data Mitra &amp; MoU MBKM
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Direktori instansi mitra, status perjanjian kerja sama (MoU/PKS), dan rekap penempatan mahasiswa.
                </p>
            </div>
        </div>
    </x-slot>

    <script>
        window.mbkmPartnersPage = function () {
            return {
                modalOpen: false,
                isEdit: false,
                syncing: false,
                mapQuery: '',
                mapStatus: '',
                mapInstance: null,
                mapMarker: null,
                mapLoaded: false,
                mapRetryCount: 0,
                formAction: @json(route('mbkm.partners.store')),
                form: {
                    name: '',
                    category: @json(\App\Models\MbkmPartner::CATEGORIES[0]),
                    city: '',
                    address: '',
                    latitude: '',
                    longitude: '',
                    geofence_radius_m: 200,
                    contact_person: '',
                    contact_phone: '',
                    contact_email: '',
                    mou_number: '',
                    mou_start_date: '',
                    mou_end_date: '',
                    is_active: true,
                    notes: '',
                },
                openCreate() {
                    this.isEdit = false;
                    this.formAction = @json(route('mbkm.partners.store'));
                    this.form = { name: '', category: @json(\App\Models\MbkmPartner::CATEGORIES[0]), city: '', address: '', latitude: '', longitude: '', geofence_radius_m: 200, contact_person: '', contact_phone: '', contact_email: '', mou_number: '', mou_start_date: '', mou_end_date: '', is_active: true, notes: '' };
                    this.mapQuery = '';
                    this.mapStatus = '';
                    this.modalOpen = true;
                    this.$nextTick(() => setTimeout(() => this.initMap(), 120));
                },
                openEdit(p) {
                    this.isEdit = true;
                    this.formAction = p.update_url;
                    this.form = {
                        name: p.name || '',
                        category: p.category || @json(\App\Models\MbkmPartner::CATEGORIES[0]),
                        city: p.city || '',
                        address: p.address || '',
                        latitude: p.latitude !== null && p.latitude !== undefined ? String(p.latitude) : '',
                        longitude: p.longitude !== null && p.longitude !== undefined ? String(p.longitude) : '',
                        geofence_radius_m: p.geofence_radius_m || 200,
                        contact_person: p.contact_person || '',
                        contact_phone: p.contact_phone || '',
                        contact_email: p.contact_email || '',
                        mou_number: p.mou_number || '',
                        mou_start_date: p.mou_start_date || '',
                        mou_end_date: p.mou_end_date || '',
                        is_active: !!p.is_active,
                        notes: p.notes || '',
                    };
                    this.mapQuery = '';
                    this.mapStatus = '';
                    this.modalOpen = true;
                    this.$nextTick(() => setTimeout(() => this.initMap(), 120));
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
                updateGeofenceSource(lng, lat, radius) {
                    if (!this.mapInstance || !this.mapLoaded) return;
                    const geojson = this.createCircleGeoJSON(lng, lat, radius);
                    const src = this.mapInstance.getSource('partner-geofence');
                    if (src) {
                        src.setData(geojson);
                    } else {
                        this.mapInstance.addSource('partner-geofence', { type: 'geojson', data: geojson });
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
                    }
                },
                initMap() {
                    if (typeof maplibregl === 'undefined') {
                        if (this.mapRetryCount < 25) {
                            this.mapRetryCount++;
                            setTimeout(() => this.initMap(), 150);
                        }
                        return;
                    }
                    const lat = parseFloat(this.form.latitude) || -6.5715;
                    const lng = parseFloat(this.form.longitude) || 107.7587;
                    const radius = Math.max(25, parseInt(this.form.geofence_radius_m || 200, 10));

                    if (!this.mapInstance) {
                        this.mapInstance = new maplibregl.Map({
                            container: 'partnerGeofenceMap',
                            style: 'https://tiles.openfreemap.org/styles/liberty',
                            center: [lng, lat],
                            zoom: this.form.latitude ? 16 : 13,
                        });
                        this.mapInstance.addControl(new maplibregl.NavigationControl({ showCompass: true }), 'bottom-right');

                        const pinEl = document.createElement('div');
                        pinEl.className = 'mbkm-partner-pin';
                        pinEl.innerHTML = '<span style="width:8px;height:8px;border-radius:9999px;background:#ffffff;display:block;"></span>';
                        this.mapMarker = new maplibregl.Marker({ element: pinEl, draggable: true })
                            .setLngLat([lng, lat])
                            .addTo(this.mapInstance);

                        this.mapMarker.on('dragend', () => {
                            const pos = this.mapMarker.getLngLat();
                            this.setMapCoords(pos.lat, pos.lng, false);
                        });
                        this.mapInstance.on('click', (e) => {
                            this.setMapCoords(e.lngLat.lat, e.lngLat.lng, false);
                        });
                        this.mapInstance.on('load', () => {
                            this.mapLoaded = true;
                            const curLat = parseFloat(this.form.latitude) || lat;
                            const curLng = parseFloat(this.form.longitude) || lng;
                            const curRad = Math.max(25, parseInt(this.form.geofence_radius_m || 200, 10));
                            this.updateGeofenceSource(curLng, curLat, curRad);
                        });
                    } else {
                        this.setMapCoords(lat, lng, true);
                    }
                    setTimeout(() => this.mapInstance && this.mapInstance.resize(), 200);
                },
                setMapCoords(lat, lng, pan = true) {
                    this.form.latitude = Number(lat).toFixed(7);
                    this.form.longitude = Number(lng).toFixed(7);
                    const radius = Math.max(25, parseInt(this.form.geofence_radius_m || 200, 10));
                    if (this.mapMarker && this.mapInstance) {
                        this.mapMarker.setLngLat([lng, lat]);
                        this.updateGeofenceSource(lng, lat, radius);
                        if (pan) {
                            this.mapInstance.easeTo({ center: [lng, lat], zoom: 16, duration: 500 });
                        }
                    }
                },
                syncRadius() {
                    const lat = parseFloat(this.form.latitude) || -6.5715;
                    const lng = parseFloat(this.form.longitude) || 107.7587;
                    const radius = Math.max(25, parseInt(this.form.geofence_radius_m || 200, 10));
                    this.updateGeofenceSource(lng, lat, radius);
                },
                async searchLocation() {
                    const q = (this.mapQuery || '').trim();
                    if (!q) return;
                    this.mapStatus = 'Mencari lokasi...';
                    const coordMatch = q.match(/(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/);
                    if (coordMatch) {
                        this.setMapCoords(parseFloat(coordMatch[1]), parseFloat(coordMatch[2]), true);
                        this.mapStatus = 'Koordinat diterapkan ke peta.';
                        return;
                    }
                    try {
                        const res = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(q));
                        const data = await res.json();
                        if (Array.isArray(data) && data.length > 0) {
                            this.setMapCoords(parseFloat(data[0].lat), parseFloat(data[0].lon), true);
                            this.mapStatus = 'Ditemukan: ' + (data[0].display_name || q);
                        } else {
                            this.mapStatus = 'Lokasi tidak ditemukan. Coba tambahkan nama kota (mis. "Bawaslu Subang") atau tempel koordinat Google Maps.';
                        }
                    } catch (e) {
                        this.mapStatus = 'Gagal menghubungi layanan pencarian peta.';
                    }
                },
                useCurrentLocation() {
                    if (!navigator.geolocation) return;
                    navigator.geolocation.getCurrentPosition((pos) => {
                        this.setMapCoords(pos.coords.latitude, pos.coords.longitude, true);
                    });
                }
            };
        };
    </script>

    <div class="space-y-6 pb-12" x-data="mbkmPartnersPage()">
        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-xs sm:text-sm font-semibold text-emerald-800 dark:text-emerald-200">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-xs sm:text-sm font-semibold text-rose-800 dark:text-rose-200">
                {{ session('error') }}
            </div>
        @endif

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Mitra</p>
                <p class="text-2xl font-bold text-slate-800 dark:text-slate-100 mt-1 tabular-nums">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">MoU Aktif</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ number_format($stats['mou_active']) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">MoU Segera Berakhir</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ number_format($stats['mou_expiring']) }}</p>
            </div>
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 sm:p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Penempatan</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ number_format($stats['total_placements']) }}</p>
            </div>
        </section>

        {{-- 2-Tier Table Card --}}
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100">Direktori Mitra MBKM / Kerja Praktik</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Mitra aktif dapat langsung dipilih mahasiswa saat mengajukan pendaftaran MBKM.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <form action="{{ route('mbkm.partners.sync-fasilkom') }}" method="POST" @submit="syncing = true">
                        @csrf
                        <button type="submit" :disabled="syncing"
                                class="h-10 px-4 rounded-xl bg-white hover:bg-slate-50 text-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer disabled:opacity-60">
                            <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" :class="{ 'animate-spin': syncing }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            <span x-text="syncing ? 'Menyinkronkan...' : 'Sinkron Web Fasilkom'"></span>
                        </button>
                    </form>
                    <button type="button" @click="openCreate()"
                            class="h-10 px-4 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-2 cursor-pointer">
                        <span>+ Tambah Mitra</span>
                    </button>
                </div>
            </div>

            <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40">
                <form method="GET" action="{{ route('mbkm.partners.index') }}" class="flex flex-wrap items-center gap-2.5">
                    <div class="relative w-full sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 dark:text-slate-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </span>
                        <input type="text" name="search" value="{{ $filters['search'] }}"
                               @input.debounce.400ms="$el.form.submit()"
                               placeholder="Cari nama mitra, kota, nomor MoU..."
                               class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs pl-9 pr-9 focus:border-orange-500 focus:ring-orange-500">
                        @if($filters['search'] !== '')
                            <button type="button"
                                    @click="$el.previousElementSibling.value = ''; $el.form.submit()"
                                    aria-label="Hapus pencarian"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        @endif
                    </div>
                    <select name="category" onchange="this.form.submit()" class="w-full sm:w-56 h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs pl-3.5 pr-9 focus:border-orange-500 focus:ring-orange-500">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" @selected($filters['category'] === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select>
                    @if($filters['search'] !== '' || $filters['category'] !== '')
                        <a href="{{ route('mbkm.partners.index') }}" class="h-10 px-3.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-semibold inline-flex items-center">Reset</a>
                    @endif
                </form>
            </div>

            <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-left text-xs">
                    <thead class="bg-slate-50/70 dark:bg-slate-800/50">
                        <tr>
                            <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Nama Mitra &amp; Kategori</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">Kota &amp; PIC</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400">MoU / PKS</th>
                            <th class="px-4 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-center">Mahasiswa</th>
                            <th class="px-5 py-3 font-bold uppercase text-[11px] text-slate-500 dark:text-slate-400 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($partners as $p)
                            @php
                                $mouBadge = $p->mou_status_badge;
                                $editPayload = [
                                    'update_url' => route('mbkm.partners.update', $p),
                                    'name' => $p->name,
                                    'category' => $p->category,
                                    'city' => $p->city,
                                    'address' => $p->address,
                                    'latitude' => $p->latitude,
                                    'longitude' => $p->longitude,
                                    'geofence_radius_m' => $p->geofence_radius_m ?? 200,
                                    'contact_person' => $p->contact_person,
                                    'contact_phone' => $p->contact_phone,
                                    'contact_email' => $p->contact_email,
                                    'mou_number' => $p->mou_number,
                                    'mou_start_date' => $p->mou_start_date?->toDateString(),
                                    'mou_end_date' => $p->mou_end_date?->toDateString(),
                                    'is_active' => $p->is_active,
                                    'notes' => $p->notes,
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/30">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-800 dark:text-slate-100">{{ $p->name }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-1.5 mt-0.5">
                                        <span>{{ $p->category }}</span>
                                        @if($p->hasGeofence())
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/60">
                                                Geofence {{ $p->geofence_radius_m ?? 200 }} m
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="text-slate-700 dark:text-slate-200">{{ $p->city ?: '-' }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $p->contact_person ?: '-' }} {{ $p->contact_phone ? '(' . $p->contact_phone . ')' : '' }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-status-badge :type="$mouBadge['type']" :label="$mouBadge['label']" />
                                    @if($p->mou_number)
                                        <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400 mt-1">{{ $p->mou_number }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold tabular-nums">{{ $p->registrations_count }}</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                    <button type="button" @click="openEdit(@js($editPayload))" class="text-orange-600 hover:text-orange-700 font-semibold cursor-pointer">Edit</button>
                                    <form action="{{ route('mbkm.partners.destroy', $p) }}" method="POST" class="inline" data-confirm="Hapus data mitra ini secara permanen?" data-confirm-title="Hapus Data Mitra" data-confirm-type="danger" data-confirm-button="Ya, Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-700 font-semibold cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-xs text-slate-500 dark:text-slate-400">Belum ada data mitra MBKM.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($partners->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800">{{ $partners->links() }}</div>
            @endif
        </section>

        {{-- Add/Edit Partner Modal --}}
        <div x-show="modalOpen" x-cloak @click.self="modalOpen = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" x-text="isEdit ? 'Edit Data Mitra MBKM' : 'Tambah Mitra MBKM Baru'"></h3>
                    <button type="button" @click="modalOpen = false" aria-label="Tutup dialog" class="w-8 h-8 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800 flex items-center justify-center shrink-0 transition-colors cursor-pointer"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                </div>

                <form :action="formAction" method="POST" class="p-6 space-y-4 overflow-y-auto">
                    @csrf
                    <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Nama Instansi / Mitra *</label>
                            <input type="text" name="name" x-model="form.name" required class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Kategori *</label>
                            <select name="category" x-model="form.category" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Kota / Kabupaten</label>
                            <input type="text" name="city" x-model="form.city" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">PIC / Narahubung</label>
                            <input type="text" name="contact_person" x-model="form.contact_person" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">No. Telepon PIC</label>
                            <input type="text" name="contact_phone" x-model="form.contact_phone" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Email PIC</label>
                            <input type="email" name="contact_email" x-model="form.contact_email" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Nomor MoU / PKS</label>
                            <input type="text" name="mou_number" x-model="form.mou_number" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3.5">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Mulai MoU</label>
                                <x-date-picker name="mou_start_date" x-model="form.mou_start_date" placeholder="Mulai MoU..." />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Berakhir MoU</label>
                                <x-date-picker name="mou_end_date" x-model="form.mou_end_date" placeholder="Berakhir MoU..." />
                            </div>
                        </div>
                    </div>

                    {{-- Peta Lokasi & Geofence Absensi --}}
                    <div class="p-4 rounded-xl bg-slate-50/70 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100">Titik Lokasi &amp; Radius Absensi (Geofence)</h4>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Klik atau geser pin di peta, cari nama instansi, atau tempel koordinat Google Maps.</p>
                            </div>
                            <button type="button" @click="useCurrentLocation()" class="h-8 px-3 rounded-lg bg-white hover:bg-slate-100 dark:bg-slate-900 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold cursor-pointer">
                                Lokasi Saat Ini
                            </button>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <input type="text" x-model="mapQuery" @keydown.enter.prevent="searchLocation()"
                                   placeholder="Cari instansi/alamat atau tempel koordinat (-6.5715, 107.7587)..."
                                   class="flex-1 min-w-[200px] h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs px-3">
                            <button type="button" @click="searchLocation()" class="h-9 px-3.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                                Cari di Peta
                            </button>
                        </div>
                        <p x-show="mapStatus" x-cloak class="text-[11px] text-slate-600 dark:text-slate-300" x-text="mapStatus"></p>

                        <div id="partnerGeofenceMap" class="w-full h-72 sm:h-80 rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden bg-slate-100"></div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">Latitude</label>
                                <input type="text" name="latitude" x-model="form.latitude" placeholder="-6.5715000"
                                       class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono px-3">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">Longitude</label>
                                <input type="text" name="longitude" x-model="form.longitude" placeholder="107.7587000"
                                       class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-mono px-3">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1">Radius Absensi (meter)</label>
                                <input type="number" name="geofence_radius_m" min="25" max="5000" x-model="form.geofence_radius_m" @input="syncRadius()"
                                       class="w-full h-9 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold tabular-nums px-3">
                            </div>
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                        <span>Mitra Aktif (dapat dipilih mahasiswa)</span>
                    </label>
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2.5">
                        <button type="button" @click="modalOpen = false" class="h-10 px-4 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="h-10 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold shadow-sm cursor-pointer">Simpan Mitra</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/maplibre-gl@4.7.1/dist/maplibre-gl.js" crossorigin=""></script>
    @endpush
</x-app-layout>
