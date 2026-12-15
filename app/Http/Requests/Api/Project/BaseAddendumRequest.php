<?php

namespace App\Http\Requests\Api\Project;

use App\Enums\CurrencyUnitEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class BaseAddendumRequest extends FormRequest
{
    /**
     * مسیرها از قبل با middleware مجوز پروژه محافظت شده‌اند.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * مبالغ الحاقیه به‌صورت عدد صحیح (بدون اعشار) ذخیره می‌شوند.
     *
     * @return list<string>
     */
    public static function amountRules(): array
    {
        return [
            'nullable',
            'integer',
            'min:0',
            'max:999999999999999',
        ];
    }

    /**
     * قواعد مشترک ایجاد، ویرایش و ورود اکسل الحاقیه‌ها.
     *
     * @return array<string, mixed>
     */
    public static function sharedRules(): array
    {
        return [
            'duration' => [
                'nullable',
                'integer',
                'min:0',
                'max:65535',
            ],

            'amount_rials' => self::amountRules(),

            'amount_currency' => self::amountRules(),

            'currency_unit' => [
                'nullable',
                Rule::in(CurrencyUnitEnum::names()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'number' => 'شماره الحاقیه',
            'duration' => 'مدت الحاقیه (ماه)',
            'amount_rials' => 'مبلغ الحاقیه (ریال)',
            'amount_currency' => 'مبلغ الحاقیه (ارزی)',
            'currency_unit' => 'واحد ارزی',
        ];
    }
}
