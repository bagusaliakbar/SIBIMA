<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Perwalian Akademik - {{ $period?->name ?? 'Semua Periode' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; margin: 0; padding: 14px; }
        .header { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 14px; text-transform: uppercase; letter-spacing: 0.4px; }
        .header p { margin: 3px 0 0; font-size: 9.5px; color: #475569; }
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
    <div class="header">
        <h1>Rekapitulasi Perwalian Akademik Mahasiswa</h1>
        <p>Fakultas Ilmu Komputer (FASILKOM) &mdash; Universitas Subang &bull; SIBIMA</p>
    </div>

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
