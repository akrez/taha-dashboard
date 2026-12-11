<?php

namespace App\Http\Requests\Api\Employer;

use Illuminate\Validation\Rule;

class UpdateEmployerRequest extends BaseEmployerRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $employer = $this->route('employer');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('employers', 'name')->ignore($employer),
            ],
            ...$this->sharedRules(),
        ];
    }
}
