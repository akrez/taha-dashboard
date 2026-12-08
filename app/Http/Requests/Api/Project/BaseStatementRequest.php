<?php

namespace App\Http\Requests\Api\Project;

use App\Rules\JalaliDate;
use App\Support\Digits;
use Illuminate\Foundation\Http\FormRequest;

abstract class BaseStatementRequest extends FormRequest
{
    /**
     * مسیرها از قبل با middleware مجوز صورت وضعیت محافظت شده‌اند.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * تاریخ شمسی ممکن است با ارقام فارسی/عربی ارسال شود؛ همیشه Y-m-d انگلیسی ذخیره می‌شود.
     */
    protected function prepareForValidation(): void
    {
        $value = $this->input('statement_date');

        if (is_string($value)) {
            $this->merge(['statement_date' => Digits::toEnglish(trim($value))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function sharedRules(): array
    {
        return [
            'statement_number' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
            ],

            'statement_date' => [
                'required',
                'string',
                new JalaliDate,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'statement_number' => 'شماره صورت وضعیت',
            'statement_date' => 'تاریخ صورت وضعیت',
        ];
    }
}
