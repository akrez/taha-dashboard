<?php

namespace App\Exports;

use App\Models\Addendum;
use App\Services\AddendaExportService;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class AddendaExport implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping
{
    public function __construct(private readonly AddendaExportService $exports) {}

    public function query(): Builder
    {
        return $this->exports->query();
    }

    public function headings(): array
    {
        return $this->exports->headings();
    }

    /**
     * @param  Addendum  $addendum
     */
    public function map($addendum): array
    {
        return $this->exports->map($addendum);
    }

    /**
     * Keep the project code column formatted as text so Excel preserves leading zeros.
     *
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
        ];
    }
}
