<?php

namespace App\Http\Requests\Api\Project;

use App\Enums\ActivityStatusEnum;
use App\Enums\CivilStatusEnum;
use App\Enums\ContractTypeEnum;
use App\Enums\CountryEnum;
use App\Enums\CurrencyUnitEnum;
use App\Enums\ProjectGroupEnum;
use App\Enums\ProjectTypeEnum;
use App\Enums\ProvinceEnum;
use App\Rules\JalaliDate;
use App\Support\Digits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class BaseProjectRequest extends FormRequest
{
    /**
     * تاریخ‌های شمسی پروژه.
     *
     * @var list<string>
     */
    private const DATE_FIELDS = [
        'contract_date',
        'notification_date',
        'project_start_date',
        'contract_end_date',
        'extended_contract_end_date',
        'contract_end_date_with_addendum',
    ];

    /**
     * مسیرها از قبل با middleware مجوز پروژه محافظت شده‌اند.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * تاریخ‌های شمسی ممکن است با ارقام فارسی/عربی ارسال شوند؛ همیشه Y-m-d انگلیسی ذخیره می‌شود.
     */
    protected function prepareForValidation(): void
    {
        $dates = [];

        foreach (self::DATE_FIELDS as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $dates[$field] = Digits::toEnglish(trim($value));
            }
        }

        if ($dates !== []) {
            $this->merge($dates);
        }
    }

    /**
     * قواعد مشترک «کد داخلی سپهر» در ایجاد، ویرایش و ورود اکسل.
     *
     * @return list<string>
     */
    public static function internalCodeRules(): array
    {
        return ['required', 'digits_between:7,9'];
    }

    /**
     * مبالغ ریالی/ارزی به‌صورت عدد صحیح (بدون اعشار) ذخیره می‌شوند.
     *
     * @return list<string>
     */
    protected function amountRules(): array
    {
        return self::defaultAmountRules();
    }

    /**
     * @return list<string>
     */
    private static function defaultAmountRules(): array
    {
        return [
            'nullable',
            'integer',
            'min:0',
            'max:999999999999999',
        ];
    }

    /**
     * قواعد اعتبارسنجی فیلدهای پروژه (قابل استفاده در درخواست‌ها و ورود اکسل).
     *
     * @return array<string, mixed>
     */
    public static function projectRules(): array
    {
        $amountRules = self::defaultAmountRules();

        return [
            'project_name' => [
                'required',
                'string',
                'max:250',
            ],

            'short_name' => [
                'nullable',
                'string',
                'max:250',
            ],

            'contract_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^[\p{L}\p{N}\/\-_.]+$/u',
            ],

            'plan_code' => ['nullable', 'string', 'max:15'],

            // اطلاعات سازمانی
            'ministry' => ['nullable', 'string', 'max:40'],

            'consultant' => ['nullable', 'string', 'max:40'],

            'employer_id' => [
                'nullable',
                'integer',
                'exists:employers,id',
            ],

            'workshop_address' => ['nullable', 'string', 'max:255'],

            // مبالغ (عدد صحیح بدون اعشار)
            'initial_amount_rials' => $amountRules,

            'initial_amount_currency' => $amountRules,

            'aggregate_amount_rials' => $amountRules,

            'aggregate_amount_currency' => $amountRules,

            'currency_unit' => [
                'nullable',
                Rule::in(CurrencyUnitEnum::names()),
            ],

            'remaining_amount' => $amountRules,

            // اطلاعات زمانی (شمسی، Y-m-d)
            'contract_date' => ['nullable', new JalaliDate],
            'notification_date' => ['nullable', new JalaliDate],
            'project_start_date' => ['nullable', new JalaliDate],

            'initial_contract_duration' => [
                'nullable',
                'integer',
                'min:0',
                'max:65535',
            ],

            'contract_end_date' => [
                'nullable',
                new JalaliDate('project_start_date', 'تاریخ شروع'),
            ],

            'extended_contract_duration' => [
                'nullable',
                'integer',
                'min:0',
                'max:999',
            ],

            'extended_contract_end_date' => [
                'nullable',
                new JalaliDate('contract_end_date', 'تاریخ پایان'),
            ],

            // تاریخ خاتمه با الحاقیه محاسبه‌شده است و از کاربر دریافت نمی‌شود.

            // ابعاد و شاخص پروژه
            'project_dimension' => [
                'nullable',
                'numeric',
                'between:0,999999999.99',
                'decimal:0,2',
            ],

            'unit' => ['nullable', 'string', 'max:10'],
            'base_index' => ['nullable', 'string', 'max:10'],

            'base_year' => [
                'nullable',
                'digits:4',
                'integer',
            ],

            // مشخصات تخصصی
            'field' => ['nullable', 'string', 'max:10'],
            'specialization' => ['nullable', 'string', 'max:20'],
            'acquisition_method' => ['nullable', 'string', 'max:15'],
            'nature' => ['nullable', 'string', 'max:10'],

            // وضعیت و نوع پروژه
            'status_code' => ['nullable', 'string', 'max:10'],
            'project_type' => ['nullable', 'array'],
            'project_type.*' => [
                'string',
                Rule::in(ProjectTypeEnum::names()),
            ],
            'project_group' => [
                'nullable',
                Rule::in(ProjectGroupEnum::names()),
            ],
            'contract_status' => ['nullable', 'string', 'max:100'],
            'project_status' => ['nullable', 'string', 'max:20'],
            'contract_type' => [
                'nullable',
                Rule::in(ContractTypeEnum::names()),
            ],

            'is_civil' => [
                'nullable',
                Rule::in(CivilStatusEnum::names()),
            ],

            // موقعیت جغرافیایی
            'country' => [
                'nullable',
                Rule::in(CountryEnum::names()),
            ],
            'province' => [
                'nullable',
                Rule::in(ProvinceEnum::names()),
            ],
            'county' => ['nullable', 'string', 'max:15'],

            // وضعیت فعالیت
            'activity_status' => [
                'required',
                Rule::in(ActivityStatusEnum::names()),
            ],
        ];
    }

    /**
     * قواعد مشترک ایجاد و ویرایش پروژه؛ فقط یکتایی «کد داخلی سپهر» بین این دو متفاوت است.
     *
     * @return array<string, mixed>
     */
    protected function sharedRules(): array
    {
        return self::projectRules();
    }

    /**
     * برچسب فارسی فیلدها برای پیام‌های اعتبارسنجی.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            // مشخصات کلی قراردادی
            'internal_code' => __('validation.attributes.internal_code'),
            'project_name' => __('validation.attributes.project_name'),
            'short_name' => __('validation.attributes.short_name'),
            'contract_number' => __('validation.attributes.contract_number'),
            'plan_code' => 'کد طرح',
            'field' => 'رشته',
            'specialization' => 'گرایش',
            'project_dimension' => __('validation.attributes.project_dimension'),
            'unit' => __('validation.attributes.unit'),
            'country' => __('validation.attributes.country'),
            'province' => __('validation.attributes.province'),
            'county' => __('validation.attributes.county'),
            'nature' => 'ماهیت',

            // اطلاعات ریالی پروژه
            'initial_amount_rials' => __('validation.attributes.initial_amount_rials'),
            'initial_amount_currency' => __('validation.attributes.initial_amount_currency'),
            'currency_unit' => __('validation.attributes.currency_unit'),
            'remaining_amount' => 'مبلغ مانده',

            // مبلغ قرارداد براساس آخرین الحاقیه
            'aggregate_amount_rials' => 'مبلغ قرارداد ریالی',
            'aggregate_amount_currency' => 'مبلغ قرارداد ارزی',

            // اطلاعات زمانی پروژه
            'contract_date' => __('validation.attributes.contract_date'),
            'notification_date' => __('validation.attributes.notification_date'),
            'project_start_date' => __('validation.attributes.project_start_date'),
            'initial_contract_duration' => __('validation.attributes.initial_contract_duration'),
            'contract_end_date' => __('validation.attributes.contract_end_date'),
            'extended_contract_duration' => 'مدت قرارداد تمدید شده به ماه',
            'extended_contract_end_date' => 'تاریخ خاتمه پس از تمدید',

            // اطلاعات فنی پروژه
            'contract_type' => __('validation.attributes.contract_type'),
            'acquisition_method' => 'نحوه اخذ',
            'status_code' => 'شناسه وضعیت',
            'base_index' => 'شاخص مبنا',
            'base_year' => 'سال مبنا',
            'project_type' => __('validation.attributes.project_type'),
            'project_group' => __('validation.attributes.project_group'),

            // ذینفعان پروژه
            'ministry' => 'وزارتخانه',
            'employer_id' => __('validation.attributes.employer_id'),
            'consultant' => 'مشاور',
            'workshop_address' => __('validation.attributes.workshop_address'),

            // سایر
            'contract_status' => 'وضعیت قرارداد',
            'project_status' => 'وضعیت پروژه',
            'is_civil' => __('validation.attributes.is_civil'),
            'activity_status' => __('validation.attributes.activity_status'),

            // وضعیت پروژه در سیستم
            'is_active' => __('validation.attributes.is_active'),
        ];
    }
}
