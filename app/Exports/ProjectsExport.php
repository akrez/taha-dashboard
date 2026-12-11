<?php

namespace App\Exports;

use App\Models\Project;
use App\Services\ProjectExportService;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class ProjectsExport implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithMapping
{
    public function __construct(private readonly ProjectExportService $exports) {}

    public function query(): Builder
    {
        return $this->exports->query();
    }

    public function headings(): array
    {
        return $this->exports->headings();
    }

    /**
     * @param  Project  $project
     */
    public function map($project): array
    {
        return $this->exports->map($project);
    }

    /**
     * Keep code and Jalali date columns formatted as text so Excel preserves leading zeros and Y-m-d format.
     *
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'O' => NumberFormat::FORMAT_TEXT,
            'P' => NumberFormat::FORMAT_TEXT,
            'Q' => NumberFormat::FORMAT_TEXT,
            'R' => NumberFormat::FORMAT_TEXT,
        ];
    }
}
