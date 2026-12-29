<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Perwalian Akademik - {{ $period?->name ?? 'Semua Periode' }}</title>
    <style>
        @page { margin: 12mm 14mm 14mm 14mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #1e293b; margin: 0; padding: 0; line-height: 1.35; }
        .kop-surat { width: 100%; margin-bottom: 10px; text-align: center; }
        .kop-img { max-width: 100%; max-height: 105px; width: auto; height: auto; display: block; margin: 0 auto; }
        .kop-table-wrapper { border-bottom: 3px double #000; padding-bottom: 6px; }
        .kop-surat table { width: 100%; border-collapse: collapse; margin-top: 0; }
        .kop-surat td { border: none; padding: 0; vertical-align: middle; background: transparent !important; }
        .logo-cell { width: 80px; text-align: left; }
        .logo-img { width: 68px; height: auto; }
        .info-cell { text-align: center; padding-right: 80px; }
        .univ-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 14px; }
        .faculty-name { font-family: 'DejaVu Serif', 'Times New Roman', serif; font-size: 17px; font-weight: bold; }
        .accreditation { font-size: 9px; font-weight: bold; margin: 2px 0; }
        .address, .email { font-size: 8px; margin: 1px 0; }
        .doc-title {
            text-align: center;
            font-size: 12.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin: 6px 0 10px;
            text-decoration: underline;
        }
        .meta { margin-bottom: 10px; font-size: 9px; color: #334155; }
        .meta span { margin-right: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; font-weight: bold; font-size: 8.5px; text-transform: uppercase; color: #0f172a; }
        tr:nth-child(even) td { background-color: #f8fafc; }
        .num { text-align: center; }
        .risk { color: #b91c1c; font-weight: bold; }
        .ok { color: #047857; font-weight: bold; }
        .footer { margin-top: 14px; font-size: 8.5px; color: #64748b; text-align: right; }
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

    <div class="doc-title">Rekapitulasi Perwalian Akademik Mahasiswa</div>

    <div class="meta">
        <span><strong>Periode:</strong> {{ $period?->name ?? 'Semua Periode' }}</span>
        <span><strong>Cakupan:</strong> {{ $scopeLabel }}</span>
        <span><strong>Total Mahasiswa:</strong> {{ $rows->count() }}</span>
        <span><strong>Dicetak:</strong> {{ now()->locale('id')->translatedFormat('d M Y, H:i') }} WIB</span>
    </div>

    <table>
        <thead>
            <tr>
                <th class="num" style="width: 24px;">No</th>
                <th style="width: 72px;">NPM</th>
                <th>Nama Mahasiswa</th>
                <th class="num" style="width: 44px;">Angk.</th>
                <th>Dosen PA</th>
                <th style="width: 78px;">Status PA</th>
                <th style="width: 68px;">KRS Feeder</th>
                <th class="num" style="width: 34px;">SKS</th>
                <th class="num" style="width: 36px;">IPS</th>
                <th class="num" style="width: 36px;">IPK</th>
                <th>Catatan Risiko (EWS)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td class="num">{{ $index + 1 }}</td>
                    <td>{{ $row['nim'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td class="num">{{ $row['entry_year'] }}</td>
                    <td>{{ $row['advisor_name'] }}</td>
                    <td class="{{ $row['advising_status'] === 'Sudah Perwalian' ? 'ok' : '' }}">{{ $row['advising_status'] }}</td>
                    <td>{{ $row['krs_status'] }}</td>
                    <td class="num">{{ $row['krs_sks'] }}</td>
                    <td class="num">{{ $row['ips'] }}</td>
                    <td class="num">{{ $row['ipk'] }}</td>
                    <td class="{{ $row['ews_notes'] !== '-' ? 'risk' : '' }}">{{ $row['ews_notes'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="num">Tidak ada data mahasiswa untuk filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak otomatis melalui Sistem Informasi Bimbingan Mahasiswa (SIBIMA) FASILKOM UNSUB.
    </div>
</body>
</html>
