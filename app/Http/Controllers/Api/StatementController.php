<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatementItemTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Project\ImportStatementsRequest;
use App\Http\Requests\Api\Project\StoreStatementItemRequest;
use App\Http\Requests\Api\Project\StoreStatementRequest;
use App\Http\Requests\Api\Project\UpdateStatementItemRequest;
use App\Http\Requests\Api\Project\UpdateStatementRequest;
use App\Http\Resources\Api\Project\StatementItemResource;
use App\Http\Resources\Api\Project\StatementResource;
use App\Models\Project;
use App\Models\Statement;
use App\Models\StatementItem;
use App\Services\StatementExportService;
use App\Services\StatementImportService;
use App\Services\StatementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StatementController extends Controller
{
    public function __construct(private readonly StatementService $statements) {}

    public function index(Request $request, Project $project): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        return StatementResource::collection($this->statements->index($project, $search))
            ->additional($this->meta($project))
            ->response();
    }

    public function show(Statement $statement): JsonResponse
    {
        $statement = $this->statements->show($statement);

        return (new StatementResource($statement))
            ->additional($this->meta($statement->project))
            ->response();
    }

    public function store(StoreStatementRequest $request, Project $project): JsonResponse
    {
        $statement = $this->statements->create($project, $request->validated());

        return (new StatementResource($statement->load('items')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateStatementRequest $request, Statement $statement): JsonResponse
    {
        $this->statements->update($statement, $request->validated());

        return (new StatementResource($statement->load('items')))->response();
    }

    public function storeItem(StoreStatementItemRequest $request, Statement $statement): JsonResponse
    {
        $item = $this->statements->createItem($statement, $request->validated());

        return (new StatementItemResource($item))
            ->response()
            ->setStatusCode(201);
    }

    public function updateItem(UpdateStatementItemRequest $request, StatementItem $statementItem): JsonResponse
    {
        $this->statements->updateItem($statementItem, $request->validated());

        return (new StatementItemResource($statementItem))->response();
    }

    public function destroyItem(StatementItem $statementItem): JsonResponse
    {
        $this->statements->deleteItem($statementItem);

        return response()->json(['message' => 'ردیف صورت وضعیت حذف شد.']);
    }

    /**
     * Export all statements of every project to an Excel spreadsheet.
     */
    public function export(StatementExportService $exports): BinaryFileResponse
    {
        return $exports->download();
    }

    /**
     * Import statements from an Excel spreadsheet.
     */
    public function import(ImportStatementsRequest $request, StatementImportService $service): JsonResponse
    {
        $stats = $service->import($request->file('file'));

        return response()->json([
            'message' => 'اطلاعات با موفقیت پردازش و ثبت شد.',
            'data' => $stats,
        ]);
    }

    /**
     * مشخصات پروژه و انواع ردیف‌ها برای صفحات لیست و جزئیات صورت وضعیت.
     *
     * @return array<string, mixed>
     */
    private function meta(Project $project): array
    {
        return [
            'project' => [
                'id' => $project->id,
                'internal_code' => $project->internal_code,
                'project_name' => $project->project_name,
                'project_group' => $project->project_group?->name,
                'project_group_trans' => $project->project_group?->trans(),
            ],
            'item_types' => StatementItemTypeEnum::collection(),
        ];
    }
}
