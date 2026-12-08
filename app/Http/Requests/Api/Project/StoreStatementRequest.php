<?php

namespace App\Http\Requests\Api\Project;

class StoreStatementRequest extends BaseStatementRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
