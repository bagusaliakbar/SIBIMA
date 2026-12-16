<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Paket Laporan Eksekutif, AMI &amp; LKPS SIBIMA</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; margin: 18px; }
        .kop { width: 100%; border-bottom: 3px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; }
        .kop td { vertical-align: middle; }
        .title { text-align: center; font-size: 12.5px; font-weight: bold; text-transform: uppercase; margin: 8px 0 3px; }
        .subtitle { text-align: center; font-size: 9.5px; color: #475569; margin-bottom: 12px; }
        h3 { font-size: 10.5px; margin: 12px 0 5px; color: #0f172a; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 4px 6px; }
        table.data th { background: #f1f5f9; font-weight: bold; text-align: left; }
        .tc { text-align: center; }
        .tr { text-align: right; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width: 60px;">
                @if(extension_loaded('gd') && file_exists(public_path('logo_unsub.png')))
                    <img src="{{ public_path('logo_unsub.png') }}" alt="UNSUB" style="width: 50px; height: auto;">
                @endif
            </td>
            <td style="text-align: center;">
                <div style="font-size: 11px; font-weight: bold;">UNIVERSITAS SUBANG</div>
                <div style="font-size: 12px; font-weight: bold;">FAKULTAS ILMU KOMPUTER</div>
                <div style="font-size: 8.5px; color: #475569;">Sistem Informasi Bimbingan Mahasiswa (SIBIMA)</div>
            </td>
            <td style="width: 60px;"></td>
        </tr>
    </table>

    <div class="title">Paket Laporan Akreditasi (LKPS) &amp; Audit Mutu Internal (AMI)</div>
    <div class="subtitle">
        Periode: {{ $selectedPeriod?->name ?? 'Semua Periode' }} | Dicetak: {{ $generatedAt->translatedFormat('d F Y H:i') }} WIB
    </div>

    <h3>1. Ringkasan Indikator Kinerja Utama Lintas Modul</h3>
    <table class="data">
        <tr>
            <th>Mahasiswa &amp; Perwalian</th>
            <th>Rata-rata IPK</th>
            <th>MBKM &amp; Konversi</th>
            <th>Lulus &amp; Masa Studi</th>
            <th>Tracer Study (IKU 1)</th>
            <th>Indeks Kepuasan</th>
        </tr>
        <tr>
            <td class="tc">{{ $kpis['advising_done'] }}/{{ $kpis['total_students'] }} ({{ $kpis['advising_rate'] }}%)</td>
            <td class="tc">{{ number_format((float) $kpis['avg_ipk'], 2) }}</td>
            <td class="tc">{{ $kpis['mbkm_active'] + $kpis['mbkm_completed'] }} mhs ({{ $kpis['mbkm_total_sks'] }} SKS)</td>
            <td class="tc">{{ $kpis['thesis_graduated'] }} lulus ({{ $kpis['avg_study_years'] > 0 ? number_format((float) $kpis['avg_study_years'], 2) . ' thn' : '-' }})</td>
            <td class="tc">{{ $kpis['tracer_iku_rate'] }}% ({{ $kpis['tracer_respondents'] }} resp.)</td>
            <td class="tc">{{ number_format((float) $kpis['satisfaction_avg_score'], 2) }} / 4.00</td>
        </tr>
    </table>

    <h3>2. Rekapitulasi Mahasiswa, Masa Studi &amp; IPK per Angkatan</h3>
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
                <th class="tc">Masa Studi</th>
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
                    <td class="tc">{{ ($row['avg_study_years'] ?? 0) > 0 ? number_format((float) $row['avg_study_years'], 2) . ' thn' : '-' }}</td>
                    <td class="tr">{{ number_format((float) $row['avg_ipk'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="tc">Belum ada data angkatan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>3. Partisipasi &amp; Konversi SKS MBKM</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Program MBKM</th>
                <th class="tc">Aktif</th>
                <th class="tc">Selesai</th>
                <th class="tc">Total SKS</th>
                <th class="tr">Rata-rata Nilai</th>
            </tr>
        </thead>
        <tbody>
            @forelse($mbkmSummary as $row)
                <tr>
                    <td>{{ $row['program_name'] }}</td>
                    <td class="tc">{{ $row['active_count'] }}</td>
                    <td class="tc">{{ $row['completed_count'] }}</td>
                    <td class="tc">{{ $row['total_sks'] }}</td>
                    <td class="tr">{{ $row['avg_score'] > 0 ? number_format((float) $row['avg_score'], 2) : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="tc">Belum ada data MBKM.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>4. Capaian Tracer Study &amp; IKU 1 ({{ $tracerSummary['total_respondents'] }} Responden)</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Status Lulusan (F8)</th>
                <th class="tc">Jumlah</th>
                <th class="tr">Persentase</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tracerSummary['f8_breakdown'] as $row)
                <tr>
                    <td>[{{ $row['code'] }}] {{ $row['label'] }}</td>
                    <td class="tc">{{ $row['count'] }}</td>
                    <td class="tr">{{ $row['percentage'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>5. Indeks Kepuasan Stakeholder (8 Kategori)</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Kategori Survei</th>
                <th>Target</th>
                <th class="tc">Responden</th>
                <th class="tc">Skor Rata-rata</th>
                <th class="tr">Predikat</th>
            </tr>
        </thead>
        <tbody>
            @foreach($satisfactionSummary as $row)
                <tr>
                    <td>{{ $row['short_label'] }}</td>
                    <td>{{ $row['target_label'] }}</td>
                    <td class="tc">{{ $row['count'] }}</td>
                    <td class="tc">{{ $row['count'] > 0 ? number_format((float) $row['avg_score'], 2) . ' / 4.00' : '-' }}</td>
                    <td class="tr">{{ $row['predicate'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>6. Ringkasan Beban Bimbingan Dosen (Top 10)</h3>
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
