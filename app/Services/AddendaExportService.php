<?php

namespace App\Services;

use App\Exports\AddendaExport;
use App\Models\Addendum;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AddendaExportService
{
    /**
     * Ordered addendum attribute keys exported to Excel.
     *
     * @var list<string>
     */
    private const COLUMNS = [
        'internal_code',
        'number',
        'duration',
        'amount_rials',
        'amount_currency',
        'currency_unit',
    ];

    /**
     * Download all addenda of every project as an Excel spreadsheet.
     */
    public function download(): BinaryFileResponse
    {
        $fileName = 'addenda-'.date('Y-m-d-His').'.xlsx';

        return Excel::download(new AddendaExport($this), $fileName);
    }

    /**
     * Base query for exporting addenda with their project relation.
     */
    public function query(): Builder
    {
        return Addendum::query()
            ->with('project')
            ->orderBy('project_id')
            ->orderBy('number');
    }

    /**
     * Excel column headings keyed by addendum attribute name.
     *
     * @return array<string, string>
     */
    public function headingMap(): array
    {
        return [
            'internal_code' => __('addenda.headings.internal_code'),
            'number' => __('addenda.headings.number'),
            'duration' => __('addenda.headings.duration'),
            'amount_rials' => __('addenda.headings.amount_rials'),
            'amount_currency' => __('addenda.headings.amount_currency'),
            'currency_unit' => __('addenda.headings.currency_unit'),
        ];
    }

    /**
     * Excel column headings in the same order as map().
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return array_values($this->headingMap());
    }

    /**
     * Map a single Addendum model into a spreadsheet row.
     *
     * @return list<mixed>
     */
    public function map(Addendum $addendum): array
    {
        return [
            $addendum->project?->internal_code,
            $addendum->number,
            $addendum->duration,
            $addendum->amount_rials,
            $addendum->amount_currency,
            $addendum->currency_unit?->trans(),
        ];
    }
}
