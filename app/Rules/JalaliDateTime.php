<?php

namespace App\Rules;

use Closure;
use Hekmatinasser\Verta\Verta;
use Illuminate\Contracts\Validation\ValidationRule;
use Throwable;

class JalaliDateTime implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $value) !== 1) {
            $fail('قالب تاریخ و ساعت باید به صورت Y-m-d H:i باشد؛ برای نمونه 1403-05-21 14:30.');

            return;
        }

        try {
            $date = Verta::parse($value);
        } catch (Throwable) {
            $fail('تاریخ و ساعت وارد‌شده معتبر نیست.');

            return;
        }

        if ($date->format('Y-m-d H:i') !== $value) {
            $fail('تاریخ و ساعت وارد‌شده معتبر نیست.');
        }
    }
}
