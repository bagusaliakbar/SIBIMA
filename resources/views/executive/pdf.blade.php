<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Eksekutif SIBIMA</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 20px; }
        .kop { width: 100%; border-bottom: 3px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        .kop td { vertical-align: middle; }
        .title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; margin: 10px 0 4px; }
        .subtitle { text-align: center; font-size: 10px; color: #475569; margin-bottom: 14px; }
        h3 { font-size: 11px; margin: 14px 0 6px; color: #0f172a; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        table.data th { background: #f1f5f9; font-weight: bold; text-align: left; }
        .tc { text-align: center; }
        .tr { text-align: right; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width: 64px;">
                @if(extension_loaded('gd') && file_exists(public_path('logo_unsub.png')))
                    <img src="{{ public_path('logo_unsub.png') }}" alt="UNSUB" style="width: 54px; height: auto;">
                @endif
            </td>
            <td style="text-align: center;">
                <div style="font-size: 12px; font-weight: bold;">UNIVERSITAS SUBANG</div>
                <div style="font-size: 13px; font-weight: bold;">FAKULTAS ILMU KOMPUTER</div>
                <div style="font-size: 9px; color: #475569;">Sistem Informasi Bimbingan Mahasiswa (SIBIMA)</div>
            </td>
            <td style="width: 64px;"></td>
        </tr>
    </table>

    <div class="title">Laporan Eksekutif Lintas Modul &amp; AMI / LKPS</div>
    <div class="subtitle">
        Periode: {{ $selectedPeriod?->name ?? 'Semua Periode' }} | Dicetak: {{ $generatedAt->translatedFormat('d F Y H:i') }} WIB
    </div>

    <h3>1. Ringkasan Indikator Kinerja Utama (KPI)</h3>
    <table class="data">
        <tr>
            <th>Total Mahasiswa</th>
            <th>Sudah Perwalian</th>
            <th>Partisipasi MBKM</th>
            <th>Skripsi Aktif</th>
            <th>Lulus / Yudisium</th>
            <th>Rata-rata IPK</th>
        </tr>
        <tr>
            <td class="tc">{{ $kpis['total_students'] }}</td>
            <td class="tc">{{ $kpis['advising_done'] }} ({{ $kpis['advising_rate'] }}%)</td>
            <td class="tc">{{ $kpis['mbkm_active'] + $kpis['mbkm_completed'] }}</td>
            <td class="tc">{{ $kpis['thesis_active'] }}</td>
            <td class="tc">{{ $kpis['thesis_graduated'] }} ({{ $kpis['graduation_rate'] }}%)</td>
            <td class="tc">{{ number_format($kpis['avg_ipk'], 2) }}</td>
        </tr>
    </table>

    <h3>2. Rekapitulasi Capaian per Angkatan (AMI / LKPS)</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Angkatan</th>
                <th class="tc">Total Mhs</th>
                <th class="tc">Perwalian</th>
                <th class="tc">MBKM</th>
                <th class="tc">Skripsi Aktif</th>
                <th class="tc">Lulus</th>
                <th class="tc">% Lulus</th>
                <th class="tr">IPK</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cohortTable as $row)
                <tr>
                    <td>{{ $row['entry_year'] }}</td>
                    <td class="tc">{{ $row['total_students'] }}</td>
                    <td class="tc">{{ $row['advising_done'] }}</td>
                    <td class="tc">{{ $row['mbkm_count'] }}</td>
                    <td class="tc">{{ $row['thesis_active'] }}</td>
                    <td class="tc">{{ $row['graduated_count'] }}</td>
                    <td class="tc">{{ $row['graduation_rate'] }}%</td>
                    <td class="tr">{{ number_format((float) $row['avg_ipk'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="tc">Belum ada data angkatan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>3. Ringkasan Beban Bimbingan Dosen (Top 10)</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Nama Dosen</th>
                <th class="tc">PA</th>
                <th class="tc">MBKM</th>
                <th class="tc">Tugas Akhir</th>
                <th class="tc">Total</th>
                <th class="tr">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($workload->take(10) as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td class="tc">{{ $row['pa_count'] }}</td>
                    <td class="tc">{{ $row['mbkm_p1_count'] + $row['mbkm_p2_count'] }}</td>
                    <td class="tc">{{ $row['thesis_p1_count'] + $row['thesis_p2_count'] }}</td>
                    <td class="tc">{{ $row['total_load'] }}</td>
                    <td class="tr">{{ $row['status_level'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="tc">Belum ada data dosen.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
