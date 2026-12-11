<?php

namespace App\Http\Requests\Api\Employer;

use Illuminate\Validation\Rule;

class StoreEmployerRequest extends BaseEmployerRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('employers', 'name'),
            ],
            ...$this->sharedRules(),
        ];
    }
}
