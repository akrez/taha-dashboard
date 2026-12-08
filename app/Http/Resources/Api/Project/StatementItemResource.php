<?php

namespace App\Http\Resources\Api\Project;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatementItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'statement_id' => $this->statement_id,
            'type' => $this->type?->name,
            'type_trans' => $this->type?->trans(),
            'submitted_price' => $this->submitted_price,
            'approved_price' => $this->approved_price,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
