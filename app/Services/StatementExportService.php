<?php

namespace App\Services;

use App\Exports\StatementExport;
use App\Models\Statement;
use App\Models\StatementItem;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StatementExportService
{
    /**
     * Download all statements of every project as an Excel spreadsheet.
     */
    public function download(): BinaryFileResponse
    {
        $fileName = 'statements-'.date('Y-m-d-His').'.xlsx';

        return Excel::download(new StatementExport($this), $fileName);
    }

    /**
     * Flat spreadsheet rows: one row per statement item, and one row for
     * statements that do not have any items yet.
     *
     * @return Collection<int, list<mixed>>
     */
    public function rows(): Collection
    {
        return Statement::query()
            ->with(['project', 'items'])
            ->orderBy('project_id')
            ->orderBy('statement_number')
            ->orderBy('id')
            ->get()
            ->flatMap(function (Statement $statement): Collection {
                if ($statement->items->isEmpty()) {
                    return collect([$this->map($statement, null)]);
                }

                return $statement->items->map(
                    fn (StatementItem $item): array => $this->map($statement, $item),
                );
            })
            ->values();
    }

    /**
     * Excel column headings keyed by spreadsheet column name.
     *
     * @return array<string, string>
     */
    public function headingMap(): array
    {
        return [
            'internal_code' => __('statements.headings.internal_code'),
            'statement_number' => __('statements.headings.statement_number'),
            'statement_date' => __('statements.headings.statement_date'),
            'type' => __('statements.headings.type'),
            'submitted_price' => __('statements.headings.submitted_price'),
            'approved_price' => __('statements.headings.approved_price'),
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
     * Map a statement (and optionally one of its items) into a spreadsheet row.
     *
     * @return list<mixed>
     */
    public function map(Statement $statement, ?StatementItem $item): array
    {
        return [
            $statement->project?->internal_code,
            $statement->statement_number,
            $statement->statement_date,
            $item?->type?->trans(),
            $item?->submitted_price,
            $item?->approved_price,
        ];
    }
}
