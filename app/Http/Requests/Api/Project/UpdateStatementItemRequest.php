<?php

namespace App\Http\Requests\Api\Project;

class UpdateStatementItemRequest extends BaseStatementItemRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
