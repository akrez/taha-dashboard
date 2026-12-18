<?php

namespace App\Http\Requests\Api\News;

class StoreNewsRequest extends BaseNewsRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->sharedRules();
    }
}
