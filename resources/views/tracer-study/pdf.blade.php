<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Tracer Study SIBIMA</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; margin: 18px; }
        .kop { width: 100%; border-bottom: 3px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .kop td { vertical-align: middle; }
        .title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; margin: 8px 0 4px; }
        .subtitle { text-align: center; font-size: 9.5px; color: #475569; margin-bottom: 12px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 4px 6px; }
        table.data th { background: #f1f5f9; font-weight: bold; text-align: left; }
        .tc { text-align: center; }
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

    <div class="title">Laporan Rekapitulasi Tracer Study Lulusan</div>
    <div class="subtitle">
        Dicetak: {{ $generatedAt->translatedFormat('d F Y H:i') }} WIB |
        Responden: {{ $total }} |
        Keterserapan IKU: {{ $absorptionRate }}% |
        Rata-rata Masa Tunggu (F502): {{ $avgWaiting }} Bulan
    </div>

    <table class="data">
        <thead>
            <tr>
                <th class="tc" style="width: 28px;">No</th>
                <th class="tc">Survei</th>
                <th>NIM</th>
                <th>Nama</th>
                <th>Prodi</th>
                <th>Status (F8)</th>
                <th class="tc">Tunggu (F502)</th>
                <th>Perusahaan &amp; Jabatan</th>
                <th>Keeratan (F14)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($responses as $idx => $item)
                <tr>
                    <td class="tc">{{ $idx + 1 }}</td>
                    <td class="tc">{{ $item->survey_year }}</td>
                    <td>{{ $item->nim }}</td>
                    <td>{{ $item->name }}</td>
                    <td>{{ $item->study_program ?? '-' }}</td>
                    <td>[{{ $item->f8 }}] {{ $item->f8Label() }}</td>
                    <td class="tc">{{ $item->f502 !== null ? $item->f502 . ' bln' : '-' }}</td>
                    <td>{{ trim(($item->job_title ?? '') . ($item->company_name ? ' - ' . $item->company_name : ''), ' -') ?: '-' }}</td>
                    <td>{{ $item->f14Label() }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="tc">Belum ada data Tracer Study.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
