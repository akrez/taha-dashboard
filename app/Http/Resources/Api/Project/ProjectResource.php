<?php

namespace App\Http\Resources\Api\Project;

use App\Enums\CurrencyUnitEnum;
use App\Enums\ProjectTypeEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            // شناسه و مشخصات پروژه
            'internal_code' => $this->internal_code,
            'project_name' => $this->project_name,
            'short_name' => $this->short_name,
            'contract_number' => $this->contract_number,
            'plan_code' => $this->plan_code,

            // اطلاعات سازمانی
            'ministry' => $this->ministry,
            'employer_id' => $this->employer_id,
            'consultant' => $this->consultant,
            'employer' => $this->whenLoaded('employer', fn () => $this->employer ? [
                'id' => $this->employer->id,
                'name' => $this->employer->name,
                'is_active' => $this->employer->is_active,
            ] : null),

            // مبالغ
            'initial_amount_rials' => $this->initial_amount_rials,
            'initial_amount_currency' => $this->initial_amount_currency,
            'aggregate_amount_rials' => $this->aggregate_amount_rials,
            'aggregate_amount_currency' => $this->aggregate_amount_currency,
            'currency_unit' => $this->currency_unit?->name,
            'remaining_amount' => $this->remaining_amount,

            // جمع مبلغ اولیه با الحاقیه‌ها (فقط وقتی الحاقیه‌ها بارگذاری شده باشند)
            'total_amount_rials' => $this->whenLoaded('addenda', fn () => (int) ($this->initial_amount_rials ?? 0)
                + (int) $this->addenda->sum('amount_rials')),
            'currency_totals' => $this->whenLoaded('addenda', function () {
                $totals = [];

                if ($this->currency_unit instanceof CurrencyUnitEnum && $this->initial_amount_currency) {
                    $totals[$this->currency_unit->name] = (int) $this->initial_amount_currency;
                }

                foreach ($this->addenda as $addendum) {
                    $unit = $addendum->currency_unit;

                    if (! $unit instanceof CurrencyUnitEnum || ! $addendum->amount_currency) {
                        continue;
                    }

                    $totals[$unit->name] = ($totals[$unit->name] ?? 0) + (int) $addendum->amount_currency;
                }

                return collect(CurrencyUnitEnum::cases())
                    ->filter(fn (CurrencyUnitEnum $unit) => isset($totals[$unit->name]))
                    ->map(fn (CurrencyUnitEnum $unit) => [
                        'name' => $unit->name,
                        'trans' => $unit->trans(),
                        'total' => $totals[$unit->name],
                    ])
                    ->values()
                    ->all();
            }),

            // اطلاعات زمانی قرارداد (شمسی، Y-m-d)
            'contract_date' => $this->contract_date,
            'notification_date' => $this->notification_date,
            'project_start_date' => $this->project_start_date,
            'initial_contract_duration' => $this->initial_contract_duration,
            'contract_end_date' => $this->contract_end_date,
            'extended_contract_duration' => $this->extended_contract_duration,
            'extended_contract_end_date' => $this->extended_contract_end_date,
            // محاسبه‌شده از تاریخ خاتمه + مجموع مدت الحاقیه‌ها؛ ورودی کاربر نیست.
            'contract_end_date_with_addendum' => $this->contractEndDateWithAddendum(),
            'addenda_total_duration' => $this->whenLoaded('addenda', fn () => (int) $this->addenda->sum('duration')),

            // ابعاد و شاخص پروژه
            'project_dimension' => $this->project_dimension,
            'unit' => $this->unit,
            'base_index' => $this->base_index,
            'base_year' => $this->base_year,

            // آدرس محل اجرای پروژه
            'workshop_address' => $this->workshop_address,

            // مشخصات تخصصی
            'field' => $this->field,
            'specialization' => $this->specialization,
            'acquisition_method' => $this->acquisition_method,
            'nature' => $this->nature,

            // وضعیت و نوع پروژه و قرارداد
            'status_code' => $this->status_code,
            'project_type' => $this->project_type ?? [],
            'project_type_trans' => collect($this->project_type ?? [])
                ->map(fn ($type) => ProjectTypeEnum::fromString((string) $type)?->trans())
                ->filter()
                ->values()
                ->all(),
            'project_group' => $this->project_group?->name,
            'project_group_trans' => $this->project_group?->trans(),
            'contract_status' => $this->contract_status,
            'project_status' => $this->project_status,
            'contract_type' => $this->contract_type?->name,

            // وضعیت عمرانی پروژه
            'is_civil' => $this->is_civil?->name,

            // موقعیت جغرافیایی
            'country' => $this->country?->name,
            'country_trans' => $this->country?->trans(),
            'province' => $this->province?->name,
            'province_trans' => $this->province?->trans(),
            'county' => $this->county,

            // وضعیت فعالیت
            'activity_status' => $this->activity_status?->name,
            'activity_status_trans' => $this->activity_status?->trans(),

            // وضعیت پروژه در سیستم (فعال/غیرفعال)
            'is_active' => $this->is_active,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
