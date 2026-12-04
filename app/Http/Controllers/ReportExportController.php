<?php

namespace App\Http\Controllers;

use App\Support\Reports;
use Illuminate\Http\Request;
use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __invoke(Request $request, string $type, string $format)
    {
        abort_unless($request->user()->can('reports.export'), 403);
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        $filters = $request->only(['warehouse_id', 'from', 'to', 'type', 'days']);
        $report = Reports::build($type, $filters);
        $name = $type.'-'.now()->format('Ymd-His');

        return $format === 'csv' ? $this->csv($report, $name) : $this->pdf($report, $name);
    }

    private function csv(array $report, string $name): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Arabic correctly
            fputcsv($out, $report['headings']);
            foreach ($report['rows'] as $row) {
                fputcsv($out, $row);
            }
            if ($report['footer']) {
                fputcsv($out, $report['footer']);
            }
            fclose($out);
        }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function pdf(array $report, string $name)
    {
        $rtl = app()->getLocale() === 'ar';
        $dir = storage_path('app/mpdf');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8', 'format' => count($report['headings']) > 7 ? 'A4-L' : 'A4',
            'tempDir' => $dir, 'default_font' => 'dejavusans', 'default_font_size' => 9,
        ]);
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;
        if ($rtl) {
            $mpdf->SetDirectionality('rtl');
        }

        $html = view('reports.pdf', ['report' => $report, 'rtl' => $rtl])->render();
        $mpdf->WriteHTML($html);

        return response($mpdf->Output($name.'.pdf', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$name.'.pdf"',
        ]);
    }
}
