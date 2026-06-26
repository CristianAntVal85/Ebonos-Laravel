<?php

namespace App\Http\Controllers;

use App\Exports\SummaryReportExport;
use App\Services\ExcelReaderService;
use App\Services\HoursCalculatorService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class UploadController extends Controller
{
    public function index(): View
    {
        return view('upload');
    }

    public function process(Request $request, ExcelReaderService $reader, HoursCalculatorService $calculator): View
    {
        $validated = $request->validate([
            'sheet' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);

        try {
            $rows = $reader->read($validated['sheet']->getRealPath());
            $report = $calculator->calculate($rows);
        } catch (InvalidArgumentException $exception) {
            return view('upload', [
                'processingError' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return view('upload', [
                'processingError' => 'No se pudo procesar el archivo. Revisa el formato del Excel o el log de Laravel.',
            ]);
        }

        $request->session()->put('last_report', $report);

        return view('report', [
            'report' => $report,
            'processingSuccess' => 'Archivo procesado correctamente.',
        ]);
    }

    public function exportSummary(Request $request)
    {
        $report = $request->session()->get('last_report', []);

        if ($report === []) {
            return redirect()->route('upload.form')->with('processingError', 'Primero debes procesar un archivo para poder exportar el resumen.');
        }

        $filename = 'resumen-horas-' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new SummaryReportExport($report), $filename);
    }
}
