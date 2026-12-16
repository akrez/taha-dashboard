<?php

namespace App\Services;

use App\Exports\ProjectsExport;
use App\Enums\ProjectTypeEnum;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectExportService
{
    /**
     * Ordered visible project attribute keys exported to Excel.
     *
     * @var list<string>
     */
    private const COLUMNS = [
        'project_name',
        'short_name',
        'internal_code',
        'contract_number',
        'project_dimension',
        'unit',
        'country',
        'province',
        'county',
        'employer_id',
        'workshop_address',
        'initial_amount_rials',
        'initial_amount_currency',
        'currency_unit',
        'initial_contract_duration',
        'contract_date',
        'notification_date',
        'project_start_date',
        'contract_end_date',
        'activity_status',
        'is_civil',
        'contract_type',
        'project_type',
        'project_group',
        'is_active',
    ];

    /**
     * Download all projects as an Excel spreadsheet.
     */
    public function download(): BinaryFileResponse
    {
        $fileName = 'projects-'.date('Y-m-d-His').'.xlsx';

        return Excel::download(new ProjectsExport($this), $fileName);
    }

    /**
     * Base query for exporting projects with their employer relation.
     */
    public function query(): Builder
    {
        return Project::query()
            ->with('employer')
            ->orderBy('id', 'DESC');
    }

    /**
     * Excel column headings keyed by project attribute name using translations.
     *
     * @return array<string, string>
     */
    public function headingMap(): array
    {
        $headings = [];

        foreach (self::COLUMNS as $column) {
            $headings[$column] = __("validation.attributes.{$column}");
        }

        return $headings;
    }

    /**
     * Excel column headings matching visible project fields.
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return array_values($this->headingMap());
    }

    /**
     * Map a single Project model into a spreadsheet row.
     *
     * @return list<mixed>
     */
    public function map(Project $project): array
    {
        return [
            $project->project_name,
            $project->short_name,
            $project->internal_code,
            $project->contract_number,
            $project->project_dimension,
            $project->unit,
            $project->country?->trans(),
            $project->province?->trans(),
            $project->county,
            $project->employer?->name,
            $project->workshop_address,
            $project->initial_amount_rials,
            $project->initial_amount_currency,
            $project->currency_unit?->trans(),
            $project->initial_contract_duration,
            $project->contract_date,
            $project->notification_date,
            $project->project_start_date,
            $project->contract_end_date,
            $project->activity_status?->trans(),
            $project->is_civil?->trans(),
            $project->contract_type?->trans(),
            $project->project_type
                ? implode('، ', array_map(
                    fn ($type) => ProjectTypeEnum::fromString((string) $type)?->trans() ?? (string) $type,
                    $project->project_type,
                ))
                : null,
            $project->project_group?->trans(),
            $project->is_active ? 'فعال' : '',
        ];
    }
}
