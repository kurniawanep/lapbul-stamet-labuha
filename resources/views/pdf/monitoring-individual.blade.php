<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Monitoring Performa Individu</title>
    <style>
        @page { margin: 14mm 14mm 14mm 14mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #1e293b; line-height: 1.35; }
        .doc-header { border-bottom: 2px solid #4f46e5; padding-bottom: 6px; margin-bottom: 10px; }
        .doc-title { font-size: 14px; font-weight: bold; color: #0f172a; margin: 0; letter-spacing: 0.2px; }
        .hero { background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 6px; padding: 10px 12px; margin-bottom: 10px; }
        .hero-table { width: 100%; border-collapse: collapse; }
        .hero-name { font-size: 14px; font-weight: bold; color: #0f172a; }
        .hero-meta { font-size: 8.5px; color: #475569; margin-top: 3px; }
        .hero-score-box { background: #ffffff; border: 1px solid #c7d2fe; border-radius: 6px; padding: 6px 12px; text-align: right; width: 185px; }
        .hero-score-label { font-size: 7.5px; font-weight: bold; text-transform: uppercase; color: #64748b; }
        .hero-score-val { font-size: 18px; font-weight: bold; }
        .section-title { font-size: 11px; font-weight: bold; color: #1e293b; margin: 11px 0 6px 0; border-left: 3px solid #4f46e5; padding-left: 6px; page-break-after: avoid; }
        .keep-together { page-break-inside: avoid; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 10px -5px; }
        .kpi-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 8px; width: 16.66%; vertical-align: top; }
        .kpi-label { font-size: 7px; font-weight: bold; text-transform: uppercase; color: #64748b; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #0f172a; margin: 2px 0; }
        .kpi-sub { font-size: 7px; color: #64748b; }
        .text-emerald { color: #059669; }
        .text-amber { color: #d97706; }
        .text-red { color: #dc2626; }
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
        .badge { display: inline-block; padding: 1.5px 5px; border-radius: 4px; font-size: 7.5px; font-weight: bold; }
        .badge-emerald { background: #d1fae5; color: #065f46; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        .badge-red { background: #fee2e2; color: #991b1b; }
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .bar-bg { width: 70px; height: 6px; background: #e2e8f0; border-radius: 3px; display: inline-block; overflow: hidden; vertical-align: middle; }
        .bar-fill { height: 6px; border-radius: 3px; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    @php
        $timelyPct = $staff['timely_rate_pct'] ?? 0;
        $scoreColor = $timelyPct >= 90 ? '#059669' : ($timelyPct >= 75 ? '#d97706' : '#dc2626');
    @endphp

    <!-- Main Document Title -->
    <div class="doc-header">
        <div class="doc-title">HASIL REKAPITULASI &amp; ANALISIS PERFORMA PEGAWAI OPERASIONAL</div>
    </div>

    <!-- Profile Hero -->
    <div class="hero">
        <table class="hero-table">
            <tr>
                <td style="vertical-align: middle;">
                    <div class="hero-name">
                        {{ $staff['pegawai']['nama'] ?? '-' }}
                        <span class="badge badge-blue" style="margin-left: 6px;">Peringkat #{{ $rank }} dari {{ $totalStaff }}</span>
                    </div>
                    <div class="hero-meta">
                        NIP: <strong>{{ $staff['pegawai']['nip'] ?? '-' }}</strong> &nbsp;&bull;&nbsp;
                        Jabatan: <strong>{{ $staff['pegawai']['jabatan'] ?? 'Observer & Forecaster' }}</strong> &nbsp;&bull;&nbsp;
                        Periode: <strong>{{ $monthName }} {{ $tahun }}</strong> &nbsp;&bull;&nbsp;
                        Filter: <strong>{{ $paramLabel }}</strong> &nbsp;&bull;&nbsp;
                        Dicetak: {{ $generatedAt }}
                    </div>
                </td>
                <td class="hero-score-box">
                    <div class="hero-score-label">Ketepatan Waktu Keseluruhan</div>
                    <div class="hero-score-val" style="color: {{ $scoreColor }};">
                        {{ $timelyPct }}%
                        <span style="font-size: 8.5px; color: #64748b; font-weight: normal;">({{ $staff['timely_count'] ?? 0 }}/{{ $staff['total_assigned'] ?? 0 }} slot)</span>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- KPI Quick Stats -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Total Slot Pengamatan</div>
                <div class="kpi-val">{{ $staff['total_assigned'] ?? 0 }}</div>
                <div class="kpi-sub">Slot tugas manual</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label text-emerald">Tepat Waktu</div>
                <div class="kpi-val text-emerald">{{ $staff['timely_count'] ?? 0 }}</div>
                <div class="kpi-sub">{{ $staff['timely_rate_pct'] ?? 0 }}% dari total</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label text-amber">Terlambat</div>
                <div class="kpi-val text-amber">{{ $staff['late_count'] ?? 0 }}</div>
                <div class="kpi-sub">{{ $staff['late_rate_pct'] ?? 0 }}% dari total</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label text-red">Missing Data</div>
                <div class="kpi-val text-red">{{ $staff['missing_count'] ?? 0 }}</div>
                <div class="kpi-sub">{{ $staff['missing_rate_pct'] ?? 0 }}% dari total</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Avg. Keterlambatan</div>
                <div class="kpi-val">{{ ($staff['avg_delay_minutes'] ?? 0) > 0 ? ($staff['avg_delay_minutes'] . ' mnt') : '-' }}</div>
                <div class="kpi-sub">Rata-rata delay</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label text-cyan">Diseminasi Cuaca</div>
                <div class="kpi-val text-cyan">{{ $staff['dissemination_count'] ?? 0 }} kali</div>
                <div class="kpi-sub">SIMPAN-MKG</div>
            </td>
        </tr>
    </table>

    <!-- Parameter Breakdown -->
    <div class="section-title">Performa per Jenis Data</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Jenis Data</th>
                <th class="text-center">Tepat / Total Slot</th>
                <th class="text-center">% Ketepatan Waktu</th>
                <th class="text-center">Terlambat</th>
                <th class="text-center">Rata-rata Keterlambatan</th>
                <th class="text-center">Missing</th>
            </tr>
        </thead>
        <tbody>
            @foreach(['sinop', 'metar', 'metar_auto', 'pibal_ppaa', 'pibal_ppbb', 'tafor'] as $pKey)
                @php
                    $m = $staff['breakdown'][$pKey] ?? ['total' => 0, 'timely' => 0, 'timely_pct' => 0, 'late' => 0, 'avg_delay' => 0, 'missing' => 0];
                    $pPct = $m['timely_pct'] ?? 0;
                    $barColor = $pPct >= 90 ? '#10b981' : ($pPct >= 75 ? '#f59e0b' : '#ef4444');
                @endphp
                <tr>
                    <td><strong>{{ $paramLabels[$pKey] ?? $pKey }}</strong></td>
                    <td class="text-center">{{ $m['timely'] ?? 0 }} / {{ $m['total'] ?? 0 }} slot</td>
                    <td class="text-center">
                        <div class="bar-bg"><div class="bar-fill" style="width: {{ min(100, max(0, $pPct)) }}%; background: {{ $barColor }};"></div></div>
                        <strong style="margin-left: 5px;">{{ $pPct }}%</strong>
                    </td>
                    <td class="text-center text-amber"><strong>{{ $m['late'] ?? 0 }}</strong></td>
                    <td class="text-center">{{ ($m['avg_delay'] ?? 0) > 0 ? ($m['avg_delay'] . ' mnt') : '-' }}</td>
                    <td class="text-center text-red"><strong>{{ $m['missing'] ?? 0 }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- 12-Month Trend Chart -->
    <div class="keep-together">
        <div class="section-title">Tren Performa 12 Bulan — {{ $staff['pegawai']['nama'] ?? '-' }} ({{ $paramLabel }})</div>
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

    <!-- Detailed Audit Log -->
    <div class="section-title">Riwayat Detail Keterlambatan &amp; Missing Data ({{ count($filteredDetails) }} Data)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 95px;">Jenis Data</th>
                <th style="width: 105px;">Waktu Slot (UTC)</th>
                <th style="width: 105px;">Waktu Kirim (UTC)</th>
                <th class="text-center" style="width: 75px;">Status</th>
                <th class="text-center" style="width: 55px;">Delay</th>
                <th>Keterangan &amp; Catatan Supervisi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($filteredDetails as $det)
                @php
                    $status = $det['status'] ?? '';
                    $sBadge = $status === 'Terlambat' ? 'badge-amber' : ($status === 'Missing Data' ? 'badge-red' : 'badge-blue');
                @endphp
                <tr>
                    <td><strong>{{ $det['type'] ?? '-' }}</strong></td>
                    <td>{{ $det['slot_time'] ?? '-' }}</td>
                    <td>{{ $det['sent_at'] ?? '-' }}</td>
                    <td class="text-center"><span class="badge {{ $sBadge }}">{{ $status }}</span></td>
                    <td class="text-center text-amber"><strong>{{ ($det['delay_minutes'] ?? 0) > 0 ? ('+' . $det['delay_minutes'] . ' mnt') : '-' }}</strong></td>
                    <td>{{ $det['note'] ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 14px; color: #059669;">
                        <strong>Tidak Ada Catatan Keterlambatan / Missing Data pada filter ini.</strong>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
