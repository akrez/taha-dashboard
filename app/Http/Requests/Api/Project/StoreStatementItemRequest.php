<?php

namespace App\Http\Requests\Api\Project;

class StoreStatementItemRequest extends BaseStatementItemRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
