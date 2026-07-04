<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SummaryReportExport implements FromArray, WithHeadings, ShouldAutoSize, WithEvents
{
    private array $groupEndRows = [];

    public function __construct(private readonly array $report)
    {
    }

    public function headings(): array
    {
        return [
            'Empleado',
            'Cargo',
            'Horas ordinarias',
            'Horas festivas',
            'Horas totales empleado',
            'Dias trabajados',
        ];
    }

    public function array(): array
    {
        $rows = [];
        $excelRow = 2;

        foreach ($this->report as $employee) {
            $hasRoles = false;
            $isFirstRoleRow = true;

            foreach ($employee['hours_by_role'] as $role => $summary) {
                $hasRoles = true;

                $rows[] = [
                    $isFirstRoleRow ? $employee['employee'] : '',
                    $role,
                    $summary['normal_hours'],
                    $summary['festive_hours'],
                    $isFirstRoleRow ? $employee['total_hours'] : '',
                    $isFirstRoleRow ? ($employee['worked_days'] ?? 0) : '',
                ];

                $isFirstRoleRow = false;
                $excelRow++;
            }

            if (!$hasRoles) {
                $rows[] = [
                    $employee['employee'],
                    'Sin horas computables',
                    0,
                    0,
                    $employee['total_hours'],
                    $employee['worked_days'] ?? 0,
                ];

                $excelRow++;
            }

            $this->groupEndRows[] = $excelRow - 1;
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $sheet->getHighestRow();

                if ($lastRow < 1) {
                    return;
                }

                $sheet->freezePane('A2');
                $sheet->setAutoFilter('A1:F' . $lastRow);

                $sheet->getStyle('A1:F1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['argb' => 'FFFFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FF1F4E78'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $sheet->getStyle('A2:F' . $lastRow)->applyFromArray([
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FFD9D9D9'],
                        ],
                    ],
                ]);

                foreach ($this->groupEndRows as $endRow) {
                    $sheet->getStyle('A' . $endRow . ':F' . $endRow)->applyFromArray([
                        'borders' => [
                            'bottom' => [
                                'borderStyle' => Border::BORDER_MEDIUM,
                                'color' => ['argb' => 'FF4F4F4F'],
                            ],
                        ],
                    ]);
                }
            },
        ];
    }
}
