<?php

namespace App\Exports;

use App\Services\StatementExportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class StatementExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping
{
    public function __construct(private readonly StatementExportService $exports) {}

    public function collection(): Collection
    {
        return $this->exports->rows();
    }

    public function headings(): array
    {
        return $this->exports->headings();
    }

    /**
     * @param  list<mixed>  $row
     * @return list<mixed>
     */
    public function map($row): array
    {
        return $row;
    }

    /**
     * Keep project code, statement number and Jalali date columns as text so
     * Excel preserves leading zeros and does not convert the date.
     *
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
        ];
    }
}
