<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Statement;
use App\Models\StatementItem;
use Illuminate\Database\Eloquent\Collection;

class StatementService
{
    /**
     * همهٔ صورت وضعیت‌های یک پروژه همراه ردیف‌ها.
     *
     * @return Collection<int, Statement>
     */
    public function index(Project $project): Collection
    {
        return $project->statements()
            ->with('items')
            ->orderBy('statement_number')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Project $project, array $data): Statement
    {
        return $project->statements()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Statement $statement, array $data): Statement
    {
        $statement->update($data);

        return $statement;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createItem(Statement $statement, array $data): StatementItem
    {
        return $statement->items()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateItem(StatementItem $item, array $data): StatementItem
    {
        $item->update($data);

        return $item;
    }

    public function deleteItem(StatementItem $item): void
    {
        $item->delete();
    }
}
