<?php

namespace App\Http\Requests\Api\News;

class UpdateNewsRequest extends BaseNewsRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
