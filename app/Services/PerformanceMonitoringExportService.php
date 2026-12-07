<?php

namespace App\Services;

use Carbon\Carbon;

class PerformanceMonitoringExportService
{
    protected PerformanceMonitoringService $monitoringService;

    protected array $monthNames = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    protected array $paramLabels = [
        'all' => 'Semua Parameter',
        'sinop' => 'Sinoptik (SYNOP)',
        'metar' => 'METAR Manual',
        'metar_auto' => 'METAR Auto (AWOS)',
        'pibal_ppaa' => 'PIBAL PPAA',
        'pibal_ppbb' => 'PIBAL PPBB',
        'tafor' => 'TAFOR',
    ];

    public function __construct(PerformanceMonitoringService $monitoringService)
    {
        $this->monitoringService = $monitoringService;
    }

    /**
     * Prepare view data + SVG charts for Ringkasan Keseluruhan PDF.
     */
    public function getOverviewPdfData(int $bulan, int $tahun, string $parameter = 'all'): array
    {
        $perf = $this->monitoringService->getMonthlyPerformance($bulan, $tahun);
        $trend = $this->monitoringService->get12MonthsTrend($bulan, $tahun);

        $summary = $perf['station_summary'];
        $awos = $perf['awos_summary'] ?? [];
        $dissem = $perf['dissemination_summary'] ?? [];

        // Active KPI based on selected parameter
        if ($parameter !== 'all' && isset($summary['breakdown'][$parameter])) {
            $b = $summary['breakdown'][$parameter];
            $kpi = [
                'title_slot' => 'Total Slot ' . ($this->paramLabels[$parameter] ?? $parameter),
                'total_slots' => $b['total'] ?? 0,
                'compliance_pct' => $b['timely_pct'] ?? 0,
                'total_timely' => $b['timely'] ?? 0,
                'total_late' => $b['late'] ?? 0,
                'total_missing' => $b['missing'] ?? 0,
                'avg_delay' => $b['avg_delay'] ?? 0,
            ];
        } else {
            $kpi = [
                'title_slot' => 'Total Slot Manual',
                'total_slots' => $summary['total_slots'] ?? 0,
                'compliance_pct' => $summary['overall_compliance_pct'] ?? 0,
                'total_timely' => $summary['total_timely'] ?? 0,
                'total_late' => $summary['total_late'] ?? 0,
                'total_missing' => $summary['total_missing'] ?? 0,
                'avg_delay' => 0,
            ];
        }

        $hourlyDelays = ($parameter !== 'all' && isset($perf['hourly_delays_by_param'][$parameter]))
            ? $perf['hourly_delays_by_param'][$parameter]
            : ($perf['hourly_delays'] ?? array_fill(0, 24, 0));

        // Sort staff rankings
        $staffRankings = $perf['staff_rankings'] ?? [];
        if ($parameter !== 'all') {
            usort($staffRankings, function ($a, $b) use ($parameter) {
                $pctA = $a['breakdown'][$parameter]['timely_pct'] ?? 0;
                $pctB = $b['breakdown'][$parameter]['timely_pct'] ?? 0;
                return $pctB <=> $pctA;
            });
        }

        // Build 12-month chart points for station
        $chartPoints = [];
        foreach ($trend['months'] ?? [] as $m) {
            if ($parameter !== 'all' && isset($m['station_breakdown'][$parameter])) {
                $sb = $m['station_breakdown'][$parameter];
                $total = $sb['total'] ?? 0;
                $timely = $sb['timely'] ?? 0;
                $late = $sb['late'] ?? 0;
                $chartPoints[] = [
                    'label' => $m['label'] ?? $m['key'],
                    'availability_pct' => $total > 0 ? round((($timely + $late) / $total) * 100, 1) : null,
                    'timely_pct' => $total > 0 ? ($sb['timely_pct'] ?? 0) : null,
                ];
            } else {
                $total = $m['total_slots'] ?? 0;
                $chartPoints[] = [
                    'label' => $m['label'] ?? $m['key'],
                    'availability_pct' => $total > 0 ? ($m['station_availability_pct'] ?? 0) : null,
                    'timely_pct' => $total > 0 ? ($m['station_timely_pct'] ?? 0) : null,
                ];
            }
        }

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'monthName' => $this->monthNames[$bulan] ?? (string) $bulan,
            'parameter' => $parameter,
            'paramLabel' => $this->paramLabels[$parameter] ?? 'Semua Parameter',
            'paramLabels' => $this->paramLabels,
            'generatedAt' => Carbon::now('Asia/Jayapura')->format('d M Y H:i') . ' WIT',
            'kpi' => $kpi,
            'summary' => $summary,
            'awos' => $awos,
            'dissem' => $dissem,
            'hourlyDelays' => $hourlyDelays,
            'staffRankings' => $staffRankings,
            'trendChartUri' => $this->build12MonthSvgDataUri($chartPoints),
            'hourlyChartUri' => $this->buildHourlyBarSvgDataUri($hourlyDelays),
        ];
    }

    /**
     * Prepare view data + SVG charts for Performa Individu PDF.
     */
    public function getIndividualPdfData(int $bulan, int $tahun, int $staffId, string $parameter = 'all'): array
    {
        $perf = $this->monitoringService->getMonthlyPerformance($bulan, $tahun);
        $trend = $this->monitoringService->get12MonthsTrend($bulan, $tahun);

        $staffList = $perf['staff_rankings'] ?? [];
        $rankIndex = 0;
        $activeStaff = $staffList[0] ?? null;
        foreach ($staffList as $idx => $st) {
            if ((int) ($st['pegawai']['id'] ?? 0) === $staffId) {
                $activeStaff = $st;
                $rankIndex = $idx;
                break;
            }
        }

        $resolvedStaffId = (int) ($activeStaff['pegawai']['id'] ?? $staffId);

        // Hourly delays for this staff
        $staffHourly = array_fill(0, 24, 0);
        foreach ($activeStaff['details'] ?? [] as $det) {
            if (preg_match('/\s(\d{2}):/', $det['slot_time'] ?? '', $matches)) {
                $h = (int) $matches[1];
                if ($h >= 0 && $h < 24) {
                    $staffHourly[$h]++;
                }
            }
        }

        // Filtered details
        $filteredDetails = [];
        foreach ($activeStaff['details'] ?? [] as $det) {
            $typeUpper = strtoupper($det['type'] ?? '');
            if ($parameter !== 'all') {
                if ($parameter === 'sinop' && !str_contains($typeUpper, 'SINOP')) continue;
                if ($parameter === 'metar' && !str_contains($typeUpper, 'METAR (MANUAL)')) continue;
                if ($parameter === 'metar_auto' && !str_contains($typeUpper, 'METAR AUTO')) continue;
                if ($parameter === 'pibal_ppaa' && !str_contains($typeUpper, 'PPAA')) continue;
                if ($parameter === 'pibal_ppbb' && !str_contains($typeUpper, 'PPBB')) continue;
                if ($parameter === 'tafor' && !str_contains($typeUpper, 'TAFOR')) continue;
            }
            $filteredDetails[] = $det;
        }

        // 12-month trend points for this staff
        $staffTrend = null;
        foreach ($trend['staff_trends'] ?? [] as $stTrend) {
            if ((int) ($stTrend['pegawai']['id'] ?? 0) === $resolvedStaffId) {
                $staffTrend = $stTrend;
                break;
            }
        }

        $chartPoints = [];
        foreach ($staffTrend['history'] ?? [] as $hist) {
            if ($parameter !== 'all' && isset($hist['breakdown'][$parameter])) {
                $pData = $hist['breakdown'][$parameter];
                $total = $pData['total'] ?? 0;
                $timely = $pData['timely'] ?? 0;
                $late = $pData['late'] ?? 0;
                $chartPoints[] = [
                    'label' => $hist['label'] ?? $hist['key'],
                    'availability_pct' => $total > 0 ? round((($timely + $late) / $total) * 100, 1) : null,
                    'timely_pct' => $total > 0 ? ($pData['timely_pct'] ?? 0) : null,
                ];
            } else {
                $chartPoints[] = [
                    'label' => $hist['label'] ?? $hist['key'],
                    'availability_pct' => $hist['availability_pct'] ?? null,
                    'timely_pct' => $hist['timely_pct'] ?? null,
                ];
            }
        }

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'monthName' => $this->monthNames[$bulan] ?? (string) $bulan,
            'parameter' => $parameter,
            'paramLabel' => $this->paramLabels[$parameter] ?? 'Semua Parameter',
            'paramLabels' => $this->paramLabels,
            'generatedAt' => Carbon::now('Asia/Jayapura')->format('d M Y H:i') . ' WIT',
            'staff' => $activeStaff,
            'rank' => $activeStaff ? ($rankIndex + 1) : 0,
            'totalStaff' => count($staffList),
            'staffHourly' => $staffHourly,
            'filteredDetails' => $filteredDetails,
            'trendChartUri' => $this->build12MonthSvgDataUri($chartPoints),
            'hourlyChartUri' => $this->buildHourlyBarSvgDataUri($staffHourly),
        ];
    }

    /**
     * Generate a crisp vector SVG line chart (12-Month Trend) encoded as base64 data URI for DomPDF.
     */
    protected function build12MonthSvgDataUri(array $points): string
    {
        $svgW = 760;
        $svgH = 210;
        $padL = 38;
        $padR = 20;
        $padT = 20;
        $padB = 34;
        $chartW = $svgW - $padL - $padR;
        $chartH = $svgH - $padT - $padB;

        $count = count($points);
        $getX = fn(int $idx) => $count > 1 ? $padL + ($idx / ($count - 1)) * $chartW : $padL + $chartW / 2;
        $getY = fn(float $val) => $padT + $chartH - (max(0, min(100, $val)) / 100) * $chartH;

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$svgW}\" height=\"{$svgH}\" viewBox=\"0 0 {$svgW} {$svgH}\">";
        $svg .= "<rect width=\"{$svgW}\" height=\"{$svgH}\" fill=\"#ffffff\" />";

        // Gridlines & Y labels
        foreach ([0, 25, 50, 75, 100] as $val) {
            $y = $getY($val);
            $dash = ($val === 0 || $val === 100) ? '' : ' stroke-dasharray="3,3"';
            $svg .= "<line x1=\"{$padL}\" y1=\"{$y}\" x2=\"" . ($svgW - $padR) . "\" y2=\"{$y}\" stroke=\"#e2e8f0\" stroke-width=\"1\"{$dash} />";
            $svg .= "<text x=\"" . ($padL - 6) . "\" y=\"" . ($y + 3) . "\" text-anchor=\"end\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"9\" fill=\"#64748b\">{$val}%</text>";
        }

        // Build polyline paths for availability & timeliness
        $availSegments = [];
        $timelySegments = [];
        $curAvail = [];
        $curTimely = [];

        foreach ($points as $i => $p) {
            $x = round($getX($i), 1);
            if ($p['availability_pct'] !== null) {
                $curAvail[] = "{$x}," . round($getY((float) $p['availability_pct']), 1);
            } else {
                if (count($curAvail) > 0) { $availSegments[] = $curAvail; $curAvail = []; }
            }

            if ($p['timely_pct'] !== null) {
                $curTimely[] = "{$x}," . round($getY((float) $p['timely_pct']), 1);
            } else {
                if (count($curTimely) > 0) { $timelySegments[] = $curTimely; $curTimely = []; }
            }
        }
        if (count($curAvail) > 0) $availSegments[] = $curAvail;
        if (count($curTimely) > 0) $timelySegments[] = $curTimely;

        foreach ($availSegments as $seg) {
            if (count($seg) > 1) {
                $pts = implode(' ', $seg);
                $svg .= "<polyline fill=\"none\" stroke=\"#3b82f6\" stroke-width=\"2.2\" points=\"{$pts}\" />";
            }
        }
        foreach ($timelySegments as $seg) {
            if (count($seg) > 1) {
                $pts = implode(' ', $seg);
                $svg .= "<polyline fill=\"none\" stroke=\"#10b981\" stroke-width=\"2.2\" points=\"{$pts}\" />";
            }
        }

        // Dots, value labels, and X-axis month labels
        foreach ($points as $i => $p) {
            $x = round($getX($i), 1);
            if ($p['availability_pct'] !== null) {
                $yA = round($getY((float) $p['availability_pct']), 1);
                $svg .= "<circle cx=\"{$x}\" cy=\"{$yA}\" r=\"3\" fill=\"#3b82f6\" stroke=\"#ffffff\" stroke-width=\"1.2\" />";
            }
            if ($p['timely_pct'] !== null) {
                $yT = round($getY((float) $p['timely_pct']), 1);
                $svg .= "<circle cx=\"{$x}\" cy=\"{$yT}\" r=\"3\" fill=\"#10b981\" stroke=\"#ffffff\" stroke-width=\"1.2\" />";
                $valLabel = $p['timely_pct'] . '%';
                $labelY = max(12, $yT - 7);
                $svg .= "<text x=\"{$x}\" y=\"{$labelY}\" text-anchor=\"middle\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"8\" font-weight=\"bold\" fill=\"#047857\">{$valLabel}</text>";
            }

            $parts = explode(' ', (string) ($p['label'] ?? ''));
            $mTxt = htmlspecialchars($parts[0] ?? '', ENT_XML1);
            $yTxt = htmlspecialchars($parts[1] ?? '', ENT_XML1);
            $svg .= "<text x=\"{$x}\" y=\"" . ($svgH - 16) . "\" text-anchor=\"middle\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"8.5\" fill=\"#475569\">{$mTxt}</text>";
            $svg .= "<text x=\"{$x}\" y=\"" . ($svgH - 6) . "\" text-anchor=\"middle\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"7.5\" fill=\"#94a3b8\">{$yTxt}</text>";
        }

        $svg .= '</svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Generate a 24-hour delay/missing bar chart SVG encoded as base64 data URI for DomPDF.
     */
    protected function buildHourlyBarSvgDataUri(array $hourly): string
    {
        $svgW = 760;
        $svgH = 130;
        $padL = 30;
        $padR = 12;
        $padT = 16;
        $padB = 24;
        $chartW = $svgW - $padL - $padR;
        $chartH = $svgH - $padT - $padB;

        $maxVal = max(1, (int) max($hourly));
        $slotW = $chartW / 24;
        $barW = max(8, $slotW - 6);

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$svgW}\" height=\"{$svgH}\" viewBox=\"0 0 {$svgW} {$svgH}\">";
        $svg .= "<rect width=\"{$svgW}\" height=\"{$svgH}\" fill=\"#ffffff\" />";
        $svg .= "<line x1=\"{$padL}\" y1=\"" . ($padT + $chartH) . "\" x2=\"" . ($svgW - $padR) . "\" y2=\"" . ($padT + $chartH) . "\" stroke=\"#cbd5e1\" stroke-width=\"1\" />";
        $svg .= "<line x1=\"{$padL}\" y1=\"{$padT}\" x2=\"" . ($svgW - $padR) . "\" y2=\"{$padT}\" stroke=\"#f1f5f9\" stroke-width=\"1\" stroke-dasharray=\"3,3\" />";
        $svg .= "<text x=\"" . ($padL - 5) . "\" y=\"" . ($padT + 4) . "\" text-anchor=\"end\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"8\" fill=\"#64748b\">{$maxVal}</text>";
        $svg .= "<text x=\"" . ($padL - 5) . "\" y=\"" . ($padT + $chartH + 3) . "\" text-anchor=\"end\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"8\" fill=\"#64748b\">0</text>";

        for ($h = 0; $h < 24; $h++) {
            $cnt = (int) ($hourly[$h] ?? 0);
            $cx = $padL + $h * $slotW + $slotW / 2;
            $bx = round($cx - $barW / 2, 1);

            if ($cnt > 0) {
                $bh = max(4, round(($cnt / $maxVal) * $chartH, 1));
                $by = round($padT + $chartH - $bh, 1);
                $fill = $cnt >= 3 ? '#ef4444' : '#f59e0b';
                $svg .= "<rect x=\"{$bx}\" y=\"{$by}\" width=\"{$barW}\" height=\"{$bh}\" rx=\"2\" fill=\"{$fill}\" />";
                $svg .= "<text x=\"{$cx}\" y=\"" . ($by - 3) . "\" text-anchor=\"middle\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"8\" font-weight=\"bold\" fill=\"#334155\">{$cnt}</text>";
            } else {
                $by = $padT + $chartH - 2;
                $svg .= "<rect x=\"{$bx}\" y=\"{$by}\" width=\"{$barW}\" height=\"2\" fill=\"#e2e8f0\" />";
            }

            $hrLbl = sprintf('%02d', $h);
            $svg .= "<text x=\"{$cx}\" y=\"" . ($svgH - 8) . "\" text-anchor=\"middle\" font-family=\"DejaVu Sans, sans-serif\" font-size=\"8\" fill=\"#64748b\">{$hrLbl}</text>";
        }

        $svg .= '</svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
