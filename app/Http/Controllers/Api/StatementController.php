<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatementItemTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Project\StoreStatementItemRequest;
use App\Http\Requests\Api\Project\StoreStatementRequest;
use App\Http\Requests\Api\Project\UpdateStatementItemRequest;
use App\Http\Requests\Api\Project\UpdateStatementRequest;
use App\Http\Resources\Api\Project\StatementItemResource;
use App\Http\Resources\Api\Project\StatementResource;
use App\Models\Project;
use App\Models\Statement;
use App\Models\StatementItem;
use App\Services\StatementService;
use Illuminate\Http\JsonResponse;

class StatementController extends Controller
{
    public function __construct(private readonly StatementService $statements) {}

    public function index(Project $project): JsonResponse
    {
        return StatementResource::collection($this->statements->index($project))
            ->additional([
                'project' => [
                    'id' => $project->id,
                    'internal_code' => $project->internal_code,
                    'project_name' => $project->project_name,
                    'project_group' => $project->project_group?->name,
                    'project_group_trans' => $project->project_group?->trans(),
                ],
                'item_types' => StatementItemTypeEnum::collection(),
            ])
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
}
