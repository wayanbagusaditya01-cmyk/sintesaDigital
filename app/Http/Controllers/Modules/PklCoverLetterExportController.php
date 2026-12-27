<?php

namespace App\Http\Controllers\Modules;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PklCoverLetterExportController
{
    public function __invoke(Request $request, int $notification): StreamedResponse
    {
        $record = DB::table('notifications')
            ->join('pkl_cover_letter_requests', 'pkl_cover_letter_requests.id', '=', 'notifications.pkl_cover_letter_request_id')
            ->where('notifications.id', $notification)
            ->where('notifications.user_id', $request->user()->id)
            ->where('notifications.type', 'pkl_cover_letter')
            ->select('pkl_cover_letter_requests.*')
            ->first();
        abort_unless($record, 404);

        $sections = [
            'Identitas siswa' => [
                'Nama lengkap' => $record->full_name, 'NIS / NISN' => $record->student_number,
                'Kelas' => $record->class_name, 'Jurusan / Program keahlian' => $record->major_name,
            ],
            'Tempat PKL' => [
                'Perusahaan / Instansi' => $record->company_name, 'Alamat' => $record->company_address,
                'Pimpinan' => $record->company_leader_name, 'Pembimbing industri' => $record->industry_mentor_name,
                'Telepon' => $record->company_phone, 'Email' => $record->company_email,
                'Posisi / Bidang' => $record->work_position,
            ],
            'Periode dan pembimbing' => [
                'Tanggal mulai' => $record->starts_on, 'Tanggal selesai' => $record->ends_on,
                'Kepala sekolah' => $record->principal_name, 'Guru pembimbing' => $record->school_mentor_name,
                'Jumlah siswa' => $record->student_count,
            ],
            'Surat pengantar' => [
                'Nomor surat' => $record->letter_number, 'Tanggal surat' => $record->letter_date,
                'Perihal' => $record->purpose, 'Catatan' => $record->additional_notes,
                'Status' => $record->status,
            ],
        ];

        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Surat Pengantar PKL');
        $sheet->setShowGridlines(false);
        $sheet->getColumnDimension('A')->setWidth(3);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(38);
        $sheet->getColumnDimension('D')->setWidth(24);
        $sheet->mergeCells('B2:D2');
        $sheet->setCellValue('B2', 'SURAT PENGANTAR PKL');
        $sheet->getStyle('B2:D2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '173456']],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(34);
        $row = 4;
        foreach ($sections as $heading => $fields) {
            $sheet->mergeCells("B{$row}:D{$row}");
            $sheet->setCellValue("B{$row}", $heading);
            $sheet->getStyle("B{$row}:D{$row}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '287C78']],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(23);
            $row++;
            foreach ($fields as $label => $value) {
                $sheet->mergeCells("C{$row}:D{$row}");
                $sheet->setCellValue("B{$row}", $label);
                $sheet->setCellValueExplicit("C{$row}", $value === null || $value === '' ? '—' : (string) $value, DataType::TYPE_STRING);
                $sheet->getStyle("B{$row}")->getFont()->setBold(true);
                $sheet->getStyle("B{$row}:D{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
                $sheet->getStyle("B{$row}:D{$row}")->getFill()->setFillType('solid')->getStartColor()->setRGB($row % 2 ? 'F0F5F8' : 'FFFFFF');
                $sheet->getRowDimension($row)->setRowHeight(max(22, 18 * (int) ceil(mb_strlen((string) $value) / 55)));
                $row++;
            }
            $row++;
        }
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);

        return response()->streamDownload(function () use ($book): void {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'surat-pengantar-pkl-'.$record->id.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
