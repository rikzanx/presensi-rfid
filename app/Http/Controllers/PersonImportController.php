<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportPersonsRequest;
use App\Jobs\ImportPersonsExcelJob;
use App\Jobs\SyncHikvisionPersonsJob;
use App\Services\RfidConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PersonImportController extends Controller
{
    /**
     * Show the Excel import form.
     *
     * @return \Illuminate\View\View
     */
    public function showForm()
    {
        $formats = RfidConverter::formats();

        return view('persons.import', compact('formats'));
    }

    /**
     * Download a formatted Excel (.xlsx) import template.
     *
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Personel');

        $headers = ['nomor_id', 'nama', 'tipe_karyawan', 'is_active', 'card_uid', 'card_label'];
        foreach ($headers as $colIndex => $header) {
            $cellCoordinate = Coordinate::stringFromColumnIndex($colIndex + 1) . '1';
            $sheet->setCellValue($cellCoordinate, $header);
            $sheet->getStyle($cellCoordinate)->getFont()->setBold(true);
        }

        $sampleRows = [
            ['TKO-101', 'Contoh Karyawan TKO', 'TKO', '1', '2816801681;3122358692', 'Kartu Utama;Kartu Cadangan'],
            ['TKNO-101', 'Contoh Karyawan TKNO', 'TKNO', '1', '3479046144', 'Kartu Utama'],
        ];

        foreach ($sampleRows as $rowIdx => $row) {
            $excelRow = $rowIdx + 2;
            $sheet->setCellValueExplicit("A{$excelRow}", $row[0], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$excelRow}", $row[1], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$excelRow}", $row[2], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$excelRow}", $row[3], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$excelRow}", $row[4], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$excelRow}", $row[5], DataType::TYPE_STRING);
        }

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'template_import_personel.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Store uploaded Excel file and dispatch chunked import job to database queue.
     *
     * @param  \App\Http\Requests\ImportPersonsRequest  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function import(ImportPersonsRequest $request)
    {
        $filePath = $request->file('file')->store('imports');
        $inputFormat = $request->input('input_format', RfidConverter::FORMAT_HIKPERSON);

        Cache::put('excel_import_status', [
            'state' => 'queued',
            'message' => 'File Excel masuk antrean (queue database) dan akan diproses per 200 baris (chunk).',
            'updated_at' => now()->format('d/m/Y H:i:s'),
        ], now()->addHours(6));

        ImportPersonsExcelJob::dispatch($filePath, $inputFormat);

        return redirect()
            ->route('persons.import.form')
            ->with('success', 'Import Excel telah dijadwalkan di balik layar (queue database, chunk 200 baris). Pastikan worker aktif (`php artisan queue:work`).');
    }

    /**
     * Jadwalkan sinkronisasi data personel & kartu RFID dari Hikvision HCP di background (database queue).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function syncHikvision(Request $request)
    {
        $validated = $request->validate([
            'default_tipe_karyawan' => ['required', Rule::in(['TKNO', 'TKO', 'EXTERNAL'])],
            'card_format' => ['required', Rule::in(array_keys(RfidConverter::formats()))],
        ]);

        Cache::put('hikvision_sync_status', [
            'state' => 'queued',
            'message' => 'Sinkronisasi Hikvision masuk antrean (queue database) dan menunggu diproses oleh worker.',
            'updated_at' => now()->format('d/m/Y H:i:s'),
        ], now()->addHours(6));

        SyncHikvisionPersonsJob::dispatch(
            $validated['default_tipe_karyawan'],
            $validated['card_format']
        );

        return redirect()
            ->route('persons.index')
            ->with('success', 'Sinkronisasi Hikvision telah dijadwalkan di balik layar (queue database). Pastikan queue worker aktif (`php artisan queue:work`).');
    }
}
