<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Pelaksanaan MBKM &amp; Praktik Kerja</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { font-size: 13px; margin: 0; text-transform: uppercase; }
        .header p { font-size: 9.5px; margin: 3px 0 0; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; }
        th { background: #f1f5f9; font-size: 8.5px; text-transform: uppercase; text-align: left; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rekapitulasi Pelaksanaan MBKM &amp; Praktik Kerja</h1>
        <p>Fakultas Ilmu Komputer Universitas Subang &middot; Periode: {{ $periodName }} &middot; Dicetak: {{ now()->locale('id')->translatedFormat('d M Y H:i') }} WIB</p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 24px;">No</th>
                <th>NPM</th>
                <th>Nama Mahasiswa</th>
                <th>Program BKP</th>
                <th>Mitra / Instansi</th>
                <th>Judul Kegiatan</th>
                <th>Pembimbing 1</th>
                <th>Pembimbing 2</th>
                <th class="text-center">Logbook</th>
                <th class="text-center">Nilai</th>
                <th class="text-center">SKS</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $row['npm'] }}</td>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['program'] }}</td>
                    <td>{{ $row['partner_name'] }}</td>
                    <td>{{ $row['activity_title'] }}</td>
                    <td>{{ $row['supervisor'] }}</td>
                    <td>{{ $row['supervisor2'] }}</td>
                    <td class="text-center">{{ $row['logbooks_count'] }}</td>
                    <td class="text-center">{{ $row['final_score'] }} ({{ $row['final_grade'] }})</td>
                    <td class="text-center">{{ $row['total_sks'] }}</td>
                    <td>{{ $row['status'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center">Belum ada data kegiatan MBKM / Praktik Kerja.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
