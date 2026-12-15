<?php

namespace App\Http\Requests\Api\Project;

use App\Enums\StatementItemTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class BaseStatementItemRequest extends FormRequest
{
    /**
     * مسیرها از قبل با middleware مجوز صورت وضعیت محافظت شده‌اند.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * مبالغ ردیف صورت وضعیت به‌صورت عدد صحیح (بدون اعشار) ذخیره می‌شوند.
     *
     * @return list<string>
     */
    public static function priceRules(): array
    {
        return [
            'required',
            'integer',
            'min:0',
            'max:999999999999999',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function sharedRules(): array
    {
        return [
            'type' => [
                'required',
                Rule::in(StatementItemTypeEnum::names()),
            ],

            'submitted_price' => static::priceRules(),

            'approved_price' => static::priceRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'نوع صورت وضعیت',
            'submitted_price' => 'قیمت ارسالی',
            'approved_price' => 'قیمت تاییدی',
        ];
    }
}
