<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityStatusEnum;
use App\Enums\CivilStatusEnum;
use App\Enums\ContractTypeEnum;
use App\Enums\CountryEnum;
use App\Enums\CurrencyUnitEnum;
use App\Enums\ProjectGroupEnum;
use App\Enums\ProjectTypeEnum;
use App\Enums\ProvinceEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Project\ImportProjectRequest;
use App\Http\Requests\Api\Project\StoreProjectRequest;
use App\Http\Requests\Api\Project\UpdateProjectRequest;
use App\Http\Requests\Api\Project\UpdateProjectSystemStatusRequest;
use App\Http\Resources\Api\Project\ProjectResource;
use App\Models\Project;
use App\Services\ProjectExportService;
use App\Services\ProjectImportService;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProjectController extends Controller
{
    public function index(Request $request, ProjectService $projects): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        return ProjectResource::collection($projects->index($search))->response();
    }

    /**
     * Choices for the project form.
     */
    public function options(ProjectService $projects): JsonResponse
    {
        return response()->json([
            'employers' => $projects->options()->map(fn ($employer) => [
                'id' => $employer->id,
                'name' => $employer->name,
                'is_active' => $employer->is_active,
            ])->values(),
            'civil_statuses' => CivilStatusEnum::collection(),
            'activity_statuses' => ActivityStatusEnum::collection(),
            'project_types' => ProjectTypeEnum::collection(),
            'contract_types' => ContractTypeEnum::collection(),
            'project_groups' => ProjectGroupEnum::collection(),
            'currency_units' => CurrencyUnitEnum::collection(),
            'provinces' => ProvinceEnum::collection(),
            'countries' => CountryEnum::collection(),
        ]);
    }

    public function show(Project $project): ProjectResource
    {
        return new ProjectResource($project->load(['employer', 'addenda']));
    }

    public function store(StoreProjectRequest $request, ProjectService $projects): JsonResponse
    {
        $project = $projects->create($request->validated());

        return (new ProjectResource($project->load('employer')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateProjectRequest $request, Project $project, ProjectService $projects): JsonResponse
    {
        $projects->update($project, $request->validated());

        return (new ProjectResource($project->load('employer')))->response();
    }

    /**
     * تغییر سریع وضعیت پروژه در سیستم از صفحه فهرست، بدون ارسال کل اطلاعات پروژه.
     */
    public function updateSystemStatus(
        UpdateProjectSystemStatusRequest $request,
        Project $project,
        ProjectService $projects,
    ): JsonResponse {
        $projects->updateSystemStatus($project, $request->boolean('is_active'));

        return (new ProjectResource($project->load('employer')))->response();
    }

    /**
     * Export all projects to an Excel spreadsheet.
     */
    public function export(ProjectExportService $exports): BinaryFileResponse
    {
        return $exports->download();
    }

    /**
     * Import projects from an Excel spreadsheet.
     */
    public function import(ImportProjectRequest $request, ProjectImportService $service): JsonResponse
    {
        $stats = $service->import($request->file('file'));

        return response()->json([
            'message' => 'اطلاعات با موفقیت پردازش و ثبت شد.',
            'data' => $stats,
        ]);
    }
}
