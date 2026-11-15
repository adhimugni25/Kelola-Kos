<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Kost;
use App\Services\KostReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, Kost $kost, KostReport $report): View
    {
        $period = $this->period($request->query('period'));
        $search = trim((string) $request->query('search', ''));
        $invoices = $report->invoices($kost, $period, $search);
        $invoicePaginator = $report->invoiceQuery($kost, $period, $search)->paginate(20)->withQueryString();

        return view('manage.reports.index', [
            'kost' => $kost,
            'period' => $period,
            'search' => $search,
            'occupancy' => $report->occupancy($kost),
            'invoices' => $invoices,
            'invoicePaginator' => $invoicePaginator,
            'summary' => $report->summary($invoices),
        ]);
    }

    public function export(Request $request, Kost $kost, KostReport $report): StreamedResponse
    {
        $period = $this->period($request->query('period'));
        $invoices = $report->invoices($kost, $period);
        $occupancy = $report->occupancy($kost);

        $filename = 'laporan-'.$kost->slug.'-'.$period.'.csv';

        return response()->streamDownload(function () use ($period, $invoices, $occupancy): void {
            $output = fopen('php://output', 'wb');

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['jenis', 'periode', 'keterangan', 'status', 'nominal'], ',', '"', '');

            foreach ([
                ['Total kamar', $occupancy['total']],
                ['Kamar terisi', $occupancy['occupied']],
                ['Kamar kosong', $occupancy['available']],
                ['Kamar dipesan', $occupancy['booked']],
            ] as [$label, $value]) {
                fputcsv($output, ['okupansi', $period, $label, '', $value], ',', '"', '');
            }

            fputcsv($output, ['okupansi', $period, 'Okupansi', $occupancy['rate'].'%', ''], ',', '"', '');

            foreach ($invoices as $invoice) {
                fputcsv($output, [
                    'tagihan',
                    $invoice->period,
                    $invoice->resident->full_name,
                    $invoice->status->value,
                    $invoice->total(),
                ], ',', '"', '');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function period(mixed $value): string
    {
        if (is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) === 1) {
            return $value;
        }

        return Carbon::now()->format('Y-m');
    }
}
