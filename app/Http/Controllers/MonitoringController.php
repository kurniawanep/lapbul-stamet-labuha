<?php

namespace App\Http\Controllers;

use App\Services\PerformanceMonitoringExportService;
use App\Services\PerformanceMonitoringService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class MonitoringController extends Controller
{
    protected PerformanceMonitoringService $monitoringService;
    protected PerformanceMonitoringExportService $exportService;

    public function __construct(
        PerformanceMonitoringService $monitoringService,
        PerformanceMonitoringExportService $exportService
    ) {
        $this->monitoringService = $monitoringService;
        $this->exportService = $exportService;
    }

    /**
     * Display Station Head Performance Monitoring Dashboard.
     */
    public function index(Request $request): Response
    {
        $bulan = (int) $request->input('bulan', Carbon::now()->month);
        $tahun = (int) $request->input('tahun', Carbon::now()->year);
        $parameter = (string) $request->input('parameter', 'all');
        $staffId = $request->input('staff_id') ? (int) $request->input('staff_id') : null;
        $tab = (string) $request->input('tab', 'overview');

        $performanceData = $this->monitoringService->getMonthlyPerformance($bulan, $tahun);
        $trend12Months = $this->monitoringService->get12MonthsTrend($bulan, $tahun);

        return Inertia::render('Monitoring/Index', [
            'filters' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'parameter' => $parameter,
                'staff_id' => $staffId,
                'tab' => $tab,
            ],
            'summary' => $performanceData['station_summary'],
            'dissemination_summary' => $performanceData['dissemination_summary'] ?? ['total' => 0, 'daily_avg' => 0],
            'awos_summary' => $performanceData['awos_summary'] ?? [],
            'hourly_delays' => $performanceData['hourly_delays'],
            'hourly_delays_by_param' => $performanceData['hourly_delays_by_param'] ?? [],
            'staff_rankings' => $performanceData['staff_rankings'],
            'trend_12_months' => $trend12Months,
        ]);
    }

    /**
     * Download PDF report for Ringkasan Keseluruhan (Station Overview).
     */
    public function exportOverview(Request $request): HttpResponse
    {
        $bulan = (int) $request->input('bulan', Carbon::now()->month);
        $tahun = (int) $request->input('tahun', Carbon::now()->year);
        $parameter = (string) $request->input('parameter', 'all');

        $data = $this->exportService->getOverviewPdfData($bulan, $tahun, $parameter);
        $pdf = Pdf::loadView('pdf.monitoring-overview', $data)->setPaper('a4', 'landscape');
        $filename = sprintf('monitoring-ringkasan-%04d-%02d.pdf', $tahun, $bulan);

        return $pdf->download($filename);
    }

    /**
     * Download PDF report for Performa Individu (Single Staff).
     */
    public function exportIndividual(Request $request): HttpResponse
    {
        $bulan = (int) $request->input('bulan', Carbon::now()->month);
        $tahun = (int) $request->input('tahun', Carbon::now()->year);
        $staffId = (int) $request->input('staff_id', 0);
        $parameter = (string) $request->input('parameter', 'all');

        $data = $this->exportService->getIndividualPdfData($bulan, $tahun, $staffId, $parameter);
        $pdf = Pdf::loadView('pdf.monitoring-individual', $data)->setPaper('a4', 'landscape');
        $filename = sprintf('monitoring-individu-%d-%04d-%02d.pdf', $staffId, $tahun, $bulan);

        return $pdf->download($filename);
    }
}
