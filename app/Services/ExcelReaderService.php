<?php

namespace App\Services;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelReaderService
{
    public function __construct(private readonly ShiftCodeResolver $resolver)
    {
    }

    public function read(string $filePath): array
    {
        if (!extension_loaded('zip')) {
            throw new InvalidArgumentException('Falta la extension PHP zip. Instalala para procesar .xlsx.');
        }

        if ($this->looksLikeHtmlExport($filePath)) {
            throw new InvalidArgumentException(
                'El archivo que has subido es HTML de Google Sheets renombrado como .xlsx. Descarga el cuadrante como Microsoft Excel (.xlsx) real y vuelve a intentarlo.'
            );
        }

        $sheet = IOFactory::load($filePath)->getActiveSheet();

        $headerRow = (int) config('ebonus.layout.header_row', 1);
        $employeeColumn = (int) config('ebonus.layout.employee_column', 2);
        $firstShiftColumn = (int) config('ebonus.layout.first_shift_column', 4);

        $maxRow = $sheet->getHighestDataRow();
        $maxColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $employees = [];

        for ($row = $headerRow + 1; $row <= $maxRow; $row++) {
            $employeeName = trim((string) $sheet->getCell([$employeeColumn, $row])->getFormattedValue());

            if ($employeeName === '') {
                continue;
            }

            $entries = [];

            for ($column = $firstShiftColumn; $column <= $maxColumn; $column++) {
                $codeValue = trim((string) $sheet->getCell([$column, $row])->getFormattedValue());
                $dayValue = trim((string) $sheet->getCell([$column, $headerRow])->getFormattedValue());

                if ($codeValue === '') {
                    continue;
                }

                $resolved = $this->resolver->resolve($codeValue);

                if ($resolved === null) {
                    continue;
                }

                $headerColorCandidates = $this->extractFillColorCandidates($sheet, $column, $headerRow);
                $cellColorCandidates = $this->extractFillColorCandidates($sheet, $column, $row);

                $headerColor = $headerColorCandidates[0] ?? 'FFFFFFFF';
                $cellColor = $cellColorCandidates[0] ?? 'FFFFFFFF';

                $entries[] = [
                    'day' => $dayValue,
                    'code' => $resolved['code'],
                    'role' => $resolved['role'],
                    'hours' => $resolved['hours'],
                    'is_festive' => $this->isFestiveColor($headerColorCandidates),
                    'is_non_computable' => $this->isNonComputableColor($cellColorCandidates),
                    'header_color' => $headerColor,
                    'cell_color' => $cellColor,
                ];
            }

            if ($entries !== []) {
                $employees[] = [
                    'employee' => $employeeName,
                    'entries' => $entries,
                ];
            }
        }

        return $employees;
    }

    private function normalizeArgb(string $argb): string
    {
        $clean = strtoupper(trim($argb));

        if ($clean === '') {
            return 'FFFFFFFF';
        }

        return str_pad($clean, 8, 'F', STR_PAD_LEFT);
    }

    private function extractFillColorCandidates(Worksheet $sheet, int $column, int $row): array
    {
        $fill = $sheet->getStyleByColumnAndRow($column, $row)->getFill();
        $colors = [$fill->getStartColor(), $fill->getEndColor()];
        $candidates = [];

        foreach ($colors as $color) {
            $argb = $this->normalizeArgb((string) $color->getARGB());
            $rgb = strtoupper(trim((string) $color->getRGB()));

            $candidates[] = $argb;

            if ($rgb !== '' && ctype_xdigit($rgb) && strlen($rgb) === 6) {
                $candidates[] = 'FF' . $rgb;
            }
        }

        return array_values(array_unique($candidates));
    }

    private function isFestiveColor(array $candidates): bool
    {
        $prefixes = (array) config('ebonus.colors.festive_header_prefixes', []);

        foreach ($prefixes as $prefix) {
            $normalizedPrefix = strtoupper((string) $prefix);

            foreach ($candidates as $candidate) {
                if (str_starts_with($candidate, $normalizedPrefix)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function isNonComputableColor(array $candidates): bool
    {
        $prefixes = (array) config('ebonus.colors.non_computable_prefixes', []);

        foreach ($prefixes as $prefix) {
            $normalizedPrefix = strtoupper((string) $prefix);

            foreach ($candidates as $candidate) {
                if (str_starts_with($candidate, $normalizedPrefix)) {
                    return true;
                }
            }

            if (
                $normalizedPrefix === 'FAMILY:ORANGE'
                && $this->belongsToColorFamily($candidates, 20, 55)
            ) {
                return true;
            }

            if (
                $normalizedPrefix === 'FAMILY:GREEN'
                && $this->belongsToColorFamily($candidates, 75, 170)
            ) {
                return true;
            }
        }

        return false;
    }

    private function belongsToColorFamily(array $candidates, float $minHue, float $maxHue): bool
    {
        foreach ($candidates as $candidate) {
            if (!preg_match('/^[A-F0-9]{8}$/', $candidate)) {
                continue;
            }

            $rgbHex = substr($candidate, 2, 6);
            $r = hexdec(substr($rgbHex, 0, 2)) / 255;
            $g = hexdec(substr($rgbHex, 2, 2)) / 255;
            $b = hexdec(substr($rgbHex, 4, 2)) / 255;

            $max = max($r, $g, $b);
            $min = min($r, $g, $b);
            $delta = $max - $min;

            if ($delta < 0.08) {
                continue;
            }

            if ($max === $r) {
                $hue = 60 * fmod((($g - $b) / $delta), 6);
            } elseif ($max === $g) {
                $hue = 60 * ((($b - $r) / $delta) + 2);
            } else {
                $hue = 60 * ((($r - $g) / $delta) + 4);
            }

            if ($hue < 0) {
                $hue += 360;
            }

            if ($hue >= $minHue && $hue <= $maxHue) {
                return true;
            }
        }

        return false;
    }

    private function looksLikeHtmlExport(string $filePath): bool
    {
        $handle = @fopen($filePath, 'rb');

        if ($handle === false) {
            return false;
        }

        $sample = fread($handle, 512) ?: '';
        fclose($handle);

        $sample = strtolower($sample);

        return str_contains($sample, '<!doctype html')
            || str_contains($sample, '<html')
            || str_contains($sample, 'google drive')
            || str_contains($sample, 'docs.google.com/spreadsheets');
    }
}
