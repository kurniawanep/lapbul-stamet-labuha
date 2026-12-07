<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Monitoring Performa - Ringkasan Keseluruhan</title>
    <style>
        @page { margin: 14mm 14mm 14mm 14mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #1e293b; line-height: 1.35; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 15px; font-weight: bold; color: #0f172a; margin: 0; }
        .subtitle { font-size: 9px; color: #64748b; margin-top: 3px; }
        .section-title { font-size: 11px; font-weight: bold; color: #1e293b; margin: 12px 0 6px 0; border-left: 3px solid #4f46e5; padding-left: 6px; page-break-after: avoid; }
        .keep-together { page-break-inside: avoid; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 10px -6px; }
        .kpi-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 7px 9px; width: 16.66%; vertical-align: top; }
        .kpi-label { font-size: 7.5px; font-weight: bold; text-transform: uppercase; color: #64748b; }
        .kpi-val { font-size: 14px; font-weight: bold; color: #0f172a; margin: 3px 0 2px 0; }
        .kpi-sub { font-size: 7.5px; color: #64748b; }
        .text-emerald { color: #059669; }
        .text-amber { color: #d97706; }
        .text-red { color: #dc2626; }
        .text-sky { color: #0284c7; }
        .text-cyan { color: #0e7490; }
        .chart-box { border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px; background: #ffffff; margin-bottom: 10px; }
        .legend { font-size: 8px; color: #475569; margin-top: 4px; text-align: center; }
        .dot-blue { display: inline-block; width: 10px; height: 3px; background: #3b82f6; vertical-align: middle; margin-right: 4px; }
        .dot-green { display: inline-block; width: 10px; height: 3px; background: #10b981; vertical-align: middle; margin-left: 12px; margin-right: 4px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data-table th { background: #f1f5f9; color: #334155; font-weight: bold; font-size: 8px; text-align: left; padding: 5px 6px; border: 1px solid #cbd5e1; }
        table.data-table td { padding: 4.5px 6px; border: 1px solid #e2e8f0; font-size: 8px; vertical-align: middle; }
        table.data-table tr:nth-child(even) td { background: #f8fafc; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .badge { display: inline-block; padding: 1.5px 5px; border-radius: 4px; font-size: 7.5px; font-weight: bold; }
        .badge-emerald { background: #d1fae5; color: #065f46; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        .badge-red { background: #fee2e2; color: #991b1b; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">HASIL REKAPITULASI &amp; ANALISIS PERFORMA OPERASIONAL</div>
        <div class="subtitle">
            Periode: <strong>{{ $monthName }} {{ $tahun }}</strong> &nbsp;|&nbsp;
            Parameter: <strong>{{ $paramLabel }}</strong> &nbsp;|&nbsp;
            Top Observer: <strong>{{ $summary['top_observer'] ?? '-' }}</strong> &nbsp;|&nbsp;
            Dicetak: {{ $generatedAt }}
        </div>
    </div>

    <!-- KPI Summary -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">{{ $kpi['title_slot'] }}</div>
                <div class="kpi-val">{{ $kpi['total_slots'] }}</div>
                <div class="kpi-sub">{{ $kpi['total_timely'] }} tepat waktu</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">% Ketepatan Waktu</div>
                <div class="kpi-val text-emerald">{{ $kpi['compliance_pct'] }}%</div>
                <div class="kpi-sub">Target &ge; 90%</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Total Keterlambatan</div>
                <div class="kpi-val text-amber">{{ $kpi['total_late'] }}</div>
                <div class="kpi-sub">Melebihi batas waktu</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Missing Data</div>
                <div class="kpi-val text-red">{{ $kpi['total_missing'] }}</div>
                <div class="kpi-sub">Slot tidak dikirim</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">AWOS Auto</div>
                <div class="kpi-val text-sky">{{ $awos['availability_pct'] ?? 0 }}%</div>
                <div class="kpi-sub">{{ $awos['timely'] ?? 0 }}/{{ $awos['total_slots'] ?? 0 }} tepat</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Diseminasi Cuaca</div>
                <div class="kpi-val text-cyan">{{ $dissem['total'] ?? 0 }} Kali</div>
                <div class="kpi-sub">{{ $dissem['daily_avg'] ?? 0 }} rilis / hari</div>
            </td>
        </tr>
    </table>

    <!-- 12-Month Trend Chart -->
    <div class="keep-together">
        <div class="section-title">Tren Performa Stasiun 12 Bulan ({{ $paramLabel }})</div>
        <div class="chart-box">
            <img src="{{ $trendChartUri }}" style="width: 100%; height: auto;" alt="Tren 12 Bulan">
            <div class="legend">
                <span class="dot-blue"></span> Ketercapaian Pengiriman (%)
                <span class="dot-green"></span> Ketepatan Waktu (%)
            </div>
        </div>
    </div>

    <!-- Hourly Delay Bar Chart -->
    <div class="keep-together">
        <div class="section-title">Analisis Waktu Keterlambatan / Missing Data (00–23 UTC)</div>
        <div class="chart-box">
            <img src="{{ $hourlyChartUri }}" style="width: 100%; height: auto;" alt="Keterlambatan Per Jam">
        </div>
    </div>

    <div class="page-break"></div>

    <!-- Parameter Breakdown -->
    <div class="section-title">Ringkasan Performa per Jenis Data (Stasiun)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Jenis Data</th>
                <th class="text-center">Total Slot</th>
                <th class="text-center">Tepat Waktu</th>
                <th class="text-center">Terlambat</th>
                <th class="text-center">Missing</th>
                <th class="text-center">% Ketepatan Waktu</th>
                <th class="text-center">Rata-rata Delay</th>
            </tr>
        </thead>
        <tbody>
            @foreach(['sinop', 'metar', 'metar_auto', 'pibal_ppaa', 'pibal_ppbb', 'tafor'] as $pKey)
                @php $b = $summary['breakdown'][$pKey] ?? ['total' => 0, 'timely' => 0, 'late' => 0, 'missing' => 0, 'timely_pct' => 0, 'avg_delay' => 0]; @endphp
                <tr>
                    <td><strong>{{ $paramLabels[$pKey] ?? $pKey }}</strong></td>
                    <td class="text-center">{{ $b['total'] }}</td>
                    <td class="text-center text-emerald"><strong>{{ $b['timely'] }}</strong></td>
                    <td class="text-center text-amber"><strong>{{ $b['late'] }}</strong></td>
                    <td class="text-center text-red"><strong>{{ $b['missing'] }}</strong></td>
                    <td class="text-center"><strong>{{ $b['timely_pct'] }}%</strong></td>
                    <td class="text-center">{{ $b['avg_delay'] > 0 ? $b['avg_delay'] . ' mnt' : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Staff Leaderboard -->
    <div class="section-title">Peringkat &amp; Kepatuhan Pengamatan Staf</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">Rank</th>
                <th>Nama Staf</th>
                <th class="text-center">Slot</th>
                <th class="text-center">Ketepatan</th>
                <th class="text-center">Sinop</th>
                <th class="text-center">METAR</th>
                <th class="text-center">METAR Auto</th>
                <th class="text-center">PPAA</th>
                <th class="text-center">PPBB</th>
                <th class="text-center">TAFOR</th>
                <th class="text-center">Disem.</th>
                <th class="text-center">Telat</th>
                <th class="text-center">Avg Delay</th>
                <th class="text-center">Missing</th>
            </tr>
        </thead>
        <tbody>
            @foreach($staffRankings as $idx => $st)
                @php
                    $bd = $st['breakdown'] ?? [];
                    $pct = $parameter !== 'all' && isset($bd[$parameter]) ? $bd[$parameter]['timely_pct'] : ($st['timely_rate_pct'] ?? 0);
                    $badgeClass = $pct >= 90 ? 'badge-emerald' : ($pct >= 75 ? 'badge-amber' : 'badge-red');
                @endphp
                <tr>
                    <td class="text-center"><strong>#{{ $idx + 1 }}</strong></td>
                    <td>
                        <strong>{{ $st['pegawai']['nama'] ?? '-' }}</strong><br>
                        <span style="color: #64748b; font-size: 7px;">{{ $st['pegawai']['nip'] ?? ($st['pegawai']['jabatan'] ?? 'Observer & Forecaster') }}</span>
                    </td>
                    <td class="text-center">{{ $st['total_assigned'] ?? 0 }}</td>
                    <td class="text-center"><span class="badge {{ $badgeClass }}">{{ $pct }}%</span></td>
                    <td class="text-center">{{ $bd['sinop']['timely_pct'] ?? 0 }}%</td>
                    <td class="text-center">{{ $bd['metar']['timely_pct'] ?? 0 }}%</td>
                    <td class="text-center">{{ $bd['metar_auto']['timely_pct'] ?? 0 }}%</td>
                    <td class="text-center">{{ $bd['pibal_ppaa']['timely_pct'] ?? 0 }}%</td>
                    <td class="text-center">{{ $bd['pibal_ppbb']['timely_pct'] ?? 0 }}%</td>
                    <td class="text-center">{{ $bd['tafor']['timely_pct'] ?? 0 }}%</td>
                    <td class="text-center">{{ $st['dissemination_count'] ?? 0 }}</td>
                    <td class="text-center text-amber"><strong>{{ $st['late_count'] ?? 0 }}</strong></td>
                    <td class="text-center">{{ ($st['avg_delay_minutes'] ?? 0) > 0 ? $st['avg_delay_minutes'] . ' mnt' : '-' }}</td>
                    <td class="text-center text-red"><strong>{{ $st['missing_count'] ?? 0 }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
