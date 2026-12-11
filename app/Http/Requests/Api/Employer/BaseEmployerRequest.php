<?php

namespace App\Http\Requests\Api\Employer;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseEmployerRequest extends FormRequest
{
    /**
     * The route is already guarded by the Employer permission middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function sharedRules(): array
    {
        return [
            'representative_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'digits_between:1,30'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'نام کارفرما',
            'representative_name' => 'نام نماینده',
            'address' => 'آدرس',
            'phone' => 'شماره تماس',
            'is_active' => 'وضعیت',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'کارفرمایی با این نام قبلاً ثبت شده است.',
            'phone.digits_between' => 'شماره تماس باید فقط شامل عدد باشد (حداکثر ۳۰ رقم).',
        ];
    }
}
