<?php

namespace App\Http\Requests\Api\News;

use App\Rules\JalaliDate;
use App\Support\Digits;
use Illuminate\Foundation\Http\FormRequest;

abstract class BaseNewsRequest extends FormRequest
{
    /**
     * تاریخ‌های شمسی خبر (ورودی شمسی، ذخیرهٔ میلادی).
     *
     * @var list<string>
     */
    private const DATE_FIELDS = [
        'publish_date',
    ];

    /**
     * مسیرها از قبل با middleware مجوز «اخبار» محافظت شده‌اند.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * تاریخ شمسی ممکن است با ارقام فارسی/عربی ارسال شود؛ همیشه Y-m-d انگلیسی می‌شود.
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
     * قواعد مشترک ایجاد و ویرایش خبر.
     *
     * @return array<string, mixed>
     */
    protected function sharedRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'publish_date' => ['nullable', new JalaliDate],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_visible' => ['nullable', 'boolean'],
            'show_on_home' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:5120'],
        ];
    }
}
