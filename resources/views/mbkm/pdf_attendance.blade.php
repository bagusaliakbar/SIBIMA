<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Hadir MBKM - {{ $registration->student?->identifier }}</title>
    <style>
        @page { margin: 15mm 18mm 18mm 18mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.4; }
        .kop-surat { width: 100%; margin-bottom: 14px; text-align: center; }
        .kop-img { width: 100%; height: auto; display: block; }
        .kop-table-wrapper { border-bottom: 3px double #000; padding-bottom: 6px; }
        .kop-surat table { width: 100%; border: none; border-collapse: collapse; }
        .kop-surat td { border: none; padding: 0; vertical-align: middle; }
        .kop-surat .logo-cell { width: 85px; text-align: left; }
        .kop-surat .logo-img { width: 75px; height: auto; }
        .kop-surat .info-cell { text-align: center; padding-right: 85px; }
        .kop-surat .univ-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 15px; margin: 0; }
        .kop-surat .faculty-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 18px; font-weight: bold; margin: 0; }
        .kop-surat .accreditation { font-size: 9.5px; font-weight: bold; margin: 2px 0; }
        .kop-surat .address, .kop-surat .email { font-size: 8.5px; margin: 1px 0; }
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; margin: 6px 0 14px; text-decoration: underline; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.meta td { padding: 3px 6px; vertical-align: top; }
        table.meta td.label { width: 155px; font-weight: bold; color: #334155; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        table.data th { background: #f1f5f9; font-size: 9.5px; text-transform: uppercase; text-align: left; }
        .text-center { text-align: center; }
        .sign-grid { width: 100%; margin-top: 28px; }
        .sign-grid td { width: 50%; text-align: center; vertical-align: top; }
        .sign-space { height: 55px; }
    </style>
</head>
<body>
    <div class="kop-surat">
        @if(!empty($kopBase64))
            <img src="data:image/png;base64,{{ $kopBase64 }}" class="kop-img" alt="Kop Surat FASILKOM UNSUB">
        @else
            <div class="kop-table-wrapper">
                <table>
                    <tr>
                        <td class="logo-cell">
                            @if(!empty($logoBase64))
                                <img src="data:image/png;base64,{{ $logoBase64 }}" class="logo-img" alt="Logo UNSUB">
                            @endif
                        </td>
                        <td class="info-cell">
                            <div class="univ-name">UNIVERSITAS SUBANG</div>
                            <div class="faculty-name">FAKULTAS ILMU KOMPUTER</div>
                            <div class="accreditation">Akreditasi BAIK SEKALI No. 110/SK/LAM-INFOKOM/Ak/S/VIII/2025</div>
                            <div class="address">Jalan R.A Kartini KM 3 Telp (0260) 411415 Subang</div>
                            <div class="email">E-Mail : <span style="color: #1d4ed8; text-decoration: underline;">fasilkom@unsub.ac.id</span></div>
                        </td>
                    </tr>
                </table>
            </div>
        @endif
    </div>

    <div class="doc-title">Rekap Daftar Hadir Peserta MBKM</div>

    <table class="meta">
        <tr>
            <td class="label">Nama Mahasiswa</td>
            <td>: {{ $registration->student?->name ?? '-' }} ({{ $registration->student?->identifier ?? '-' }})</td>
        </tr>
        <tr>
            <td class="label">Program / BKP MBKM</td>
            <td>: {{ $registration->program_label }} &mdash; {{ $registration->activity_title }}</td>
        </tr>
        <tr>
            <td class="label">Instansi / Mitra</td>
            <td>: {{ $registration->partner_name }}</td>
        </tr>
        <tr>
            <td class="label">Mode Absensi</td>
            <td>: {{ $registration->usesGeofenceAttendance() ? 'Lokasi / Geofence Mitra' : 'Fleksibel (Anywhere)' }}</td>
        </tr>
        <tr>
            <td class="label">Periode Akademik</td>
            <td>: {{ $registration->academicPeriod?->name ?? '-' }}</td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th style="width: 82px;">Tanggal</th>
                <th class="text-center" style="width: 75px;">Status</th>
                <th class="text-center" style="width: 55px;">{{ $registration->usesGeofenceAttendance() ? 'Masuk' : 'Mulai' }}</th>
                <th class="text-center" style="width: 55px;">{{ $registration->usesGeofenceAttendance() ? 'Pulang' : 'Selesai' }}</th>
                <th class="text-center" style="width: 50px;">Durasi</th>
                <th class="text-center" style="width: 85px;">Verifikasi</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registration->attendances as $att)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $att->attendance_date?->translatedFormat('d M Y') }}</td>
                    <td class="text-center">{{ $att->status_badge['label'] }}</td>
                    <td class="text-center">{{ $att->check_in_at?->format('H:i') ?? '-' }}</td>
                    <td class="text-center">{{ $att->check_out_at?->format('H:i') ?? '-' }}</td>
                    <td class="text-center">{{ $att->work_hours !== null ? number_format($att->work_hours, 2) . ' j' : '-' }}</td>
                    <td class="text-center">{{ $att->verification_badge['label'] }}</td>
                    <td>
                        {{ $att->notes ?: ($att->check_in_location_note ?: '-') }}
                        @if($att->check_in_distance_m !== null)
                            ({{ number_format($att->check_in_distance_m) }} m)
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Belum ada data absensi tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-grid">
        <tr>
            <td>
                <div>Mengetahui,</div>
                <div>Pembimbing 1 (Dosen Prodi)</div>
                <div class="sign-space"></div>
                <div><strong>{{ $registration->supervisor?->name ?? '..........................' }}</strong></div>
            </td>
            <td>
                <div>Subang, {{ now()->translatedFormat('d F Y') }}</div>
                <div>{{ $registration->isSupervisor2Mitra() ? 'Pembimbing Lapangan / Mitra' : 'Pembimbing 2' }}</div>
                <div class="sign-space"></div>
                <div><strong>{{ $registration->partner_mentor_name ?: $registration->second_supervisor_name }}</strong></div>
            </td>
        </tr>
    </table>
</body>
</html>
