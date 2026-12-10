<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Statement;
use App\Models\StatementItem;
use App\Support\Digits;
use Illuminate\Database\Eloquent\Collection;

class StatementService
{
    /**
     * همهٔ صورت وضعیت‌های یک پروژه همراه ردیف‌ها، با جستجوی اختیاری روی شماره و تاریخ.
     *
     * @return Collection<int, Statement>
     */
    public function index(Project $project, ?string $search = null): Collection
    {
        $rawSearch = trim((string) $search);
        $englishSearch = Digits::toEnglish($rawSearch);

        return $project->statements()
            ->with('items')
            ->when($rawSearch !== '', function ($query) use ($rawSearch, $englishSearch) {
                $query->where(function ($query) use ($rawSearch, $englishSearch) {
                    $query->where('statement_number', 'like', "%{$rawSearch}%")
                        ->orWhere('statement_number', 'like', "%{$englishSearch}%")
                        ->orWhere('statement_date', 'like', "%{$englishSearch}%");
                });
            })
            ->orderBy('statement_number')
            ->orderBy('id')
            ->get();
    }

    /**
     * جزئیات یک صورت وضعیت همراه پروژه و ردیف‌ها.
     */
    public function show(Statement $statement): Statement
    {
        return $statement->load(['project', 'items']);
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
