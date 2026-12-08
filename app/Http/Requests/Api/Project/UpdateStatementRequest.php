<?php

namespace App\Http\Requests\Api\Project;

class UpdateStatementRequest extends BaseStatementRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
