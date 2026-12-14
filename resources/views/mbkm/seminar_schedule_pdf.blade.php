<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Jadwal Seminar MBKM</title>
    <style>
        @page { margin: 12mm 14mm 14mm 14mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1e293b; line-height: 1.4; }
        .kop-surat { width: 100%; margin-bottom: 12px; text-align: center; }
        .kop-table-wrapper { width: 100%; border-bottom: 3px double #000; padding-bottom: 6px; }
        .kop-surat table { width: 100%; border: none; border-collapse: collapse; }
        .kop-surat td { border: none; padding: 0; vertical-align: middle; }
        .kop-surat .logo-cell { width: 85px; text-align: left; }
        .kop-surat .logo-img { width: 75px; height: auto; }
        .kop-surat .info-cell { text-align: center; padding-right: 85px; }
        .kop-surat .univ-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 15px; margin: 0; }
        .kop-surat .faculty-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 18px; font-weight: bold; margin: 0; }
        .kop-surat .accreditation { font-size: 9.5px; font-weight: bold; margin: 2px 0; }
        .kop-surat .address, .kop-surat .email { font-size: 8.5px; margin: 1px 0; }
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.6px; margin: 6px 0 4px; text-decoration: underline; }
        .doc-sub { text-align: center; font-size: 9.5px; color: #475569; margin-bottom: 12px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data tr { page-break-inside: avoid; }
        table.data th, table.data td { border: 1px solid #334155; padding: 5px 6px; vertical-align: top; }
        table.data th { background: #f1f5f9; font-size: 8.5px; text-transform: uppercase; text-align: center; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="kop-surat">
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
    </div>

    <div class="doc-title">
        Jadwal {{ $stage ? \App\Models\MbkmSeminar::STAGES[$stage] : 'Seminar UTS & UAS MBKM' }}
    </div>
    <div class="doc-sub">
        Periode Akademik: {{ $period?->name ?? 'Semua Periode' }} &bull; Dicetak {{ now()->locale('id')->translatedFormat('d F Y') }}
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 48px;">Tahap</th>
                <th style="width: 82px;">Tanggal &amp; Jam</th>
                <th style="width: 120px;">Mahasiswa</th>
                <th style="width: 145px;">Program &amp; Mitra</th>
                <th>Pembimbing 1 &amp; 2</th>
                <th style="width: 105px;">Penguji</th>
                <th style="width: 110px;">Metode &amp; Ruang/Link</th>
            </tr>
        </thead>
        <tbody>
            @forelse($seminars as $idx => $s)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center"><strong>{{ strtoupper($s->stage) }}</strong></td>
                    <td class="text-center">
                        {{ $s->seminar_date?->format('d/m/Y') ?? '-' }}<br>
                        {{ $s->start_time ? $s->start_time . ($s->end_time ? ' - ' . $s->end_time : '') : '-' }}
                    </td>
                    <td>
                        <strong>{{ $s->student?->name ?? '-' }}</strong><br>
                        NPM: {{ $s->student?->identifier ?? '-' }}
                    </td>
                    <td>
                        {{ $s->registration?->program_label ?? '-' }}<br>
                        {{ $s->registration?->partner_name ?? '-' }}
                    </td>
                    <td>
                        P1: {{ $s->registration?->supervisor?->name ?? '-' }}<br>
                        P2: {{ $s->registration?->second_supervisor_name ?? '-' }}
                    </td>
                    <td>{{ $s->examiner?->name ?? '-' }}</td>
                    <td>
                        {{ \App\Models\MbkmSeminar::DELIVERY_MODES[$s->delivery_mode] ?? $s->delivery_mode }}<br>
                        {{ $s->room_or_link ?? '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Belum ada jadwal Seminar MBKM.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
