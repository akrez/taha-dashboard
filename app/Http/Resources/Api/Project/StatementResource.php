<?php

namespace App\Http\Resources\Api\Project;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'statement_number' => $this->statement_number,
            'statement_date' => $this->statement_date,
            'items' => StatementItemResource::collection($this->whenLoaded('items')),
            'items_count' => $this->when(
                $this->items_count !== null || $this->relationLoaded('items'),
                fn () => (int) ($this->items_count ?? $this->items->count()),
            ),
            'submitted_total' => $this->whenLoaded(
                'items',
                fn () => (int) $this->items->sum('submitted_price'),
            ),
            'approved_total' => $this->whenLoaded(
                'items',
                fn () => (int) $this->items->sum('approved_price'),
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
