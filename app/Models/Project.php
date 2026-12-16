<?php

namespace App\Models;

use App\Enums\ActivityStatusEnum;
use App\Enums\CivilStatusEnum;
use App\Enums\ContractTypeEnum;
use App\Enums\CountryEnum;
use App\Enums\CurrencyUnitEnum;
use App\Enums\ProjectGroupEnum;
use App\Enums\ProjectTypeEnum;
use App\Enums\ProvinceEnum;
use Database\Factories\ProjectFactory;
use Hekmatinasser\Verta\Verta;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        // شناسه و مشخصات پروژه
        'internal_code',
        'project_name',
        'short_name',
        'contract_number',
        'plan_code',

        // اطلاعات سازمانی
        'ministry',
        'employer_id',
        'consultant',

        // مبالغ
        'initial_amount_rials',
        'initial_amount_currency',
        'aggregate_amount_rials',
        'aggregate_amount_currency',
        'currency_unit',
        'remaining_amount',

        // اطلاعات زمانی قرارداد
        'contract_date',
        'notification_date',
        'project_start_date',
        'initial_contract_duration',
        'contract_end_date',
        'extended_contract_duration',
        'extended_contract_end_date',
        'contract_end_date_with_addendum',

        // ابعاد و شاخص پروژه
        'project_dimension',
        'unit',
        'base_index',
        'base_year',

        // مشخصات تخصصی
        'field',
        'specialization',
        'acquisition_method',
        'nature',

        // وضعیت و نوع پروژه و قرارداد
        'status_code',
        'project_type',
        'project_group',
        'contract_status',
        'project_status',
        'contract_type',

        // عمرانی / غیرعمرانی
        'is_civil',

        // موقعیت جغرافیایی
        'country',
        'province',
        'county',

        // آدرس محل اجرای پروژه
        'workshop_address',

        // وضعیت فعالیت
        'activity_status',

        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'initial_amount_rials' => 'integer',
            'initial_amount_currency' => 'integer',
            'aggregate_amount_rials' => 'integer',
            'aggregate_amount_currency' => 'integer',
            'remaining_amount' => 'integer',
            'initial_contract_duration' => 'integer',
            'extended_contract_duration' => 'integer',
            'project_dimension' => 'decimal:2',
            'base_year' => 'integer',
            'is_active' => 'boolean',
            'is_civil' => CivilStatusEnum::class,
            'project_type' => ProjectTypeEnum::class,
            'project_group' => ProjectGroupEnum::class,
            'contract_type' => ContractTypeEnum::class,
            'currency_unit' => CurrencyUnitEnum::class,
            'activity_status' => ActivityStatusEnum::class,
            'province' => ProvinceEnum::class,
            'country' => CountryEnum::class,
        ];
    }

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function addenda(): HasMany
    {
        return $this->hasMany(Addendum::class);
    }

    public function statements(): HasMany
    {
        return $this->hasMany(Statement::class);
    }

    /**
     * مجموع مدت الحاقیه‌ها به ماه.
     */
    public function addendaDurationMonths(): int
    {
        return (int) ($this->relationLoaded('addenda')
            ? $this->addenda->sum('duration')
            : $this->addenda()->sum('duration'));
    }

    /**
     * تاریخ خاتمه قرارداد با احتساب مدت الحاقیه‌ها (شمسی، Y-m-d).
     *
     * این مقدار محاسبه‌شده است و از کاربر گرفته نمی‌شود.
     */
    public function contractEndDateWithAddendum(): ?string
    {
        return $this->addMonthsToJalali($this->contract_end_date, $this->addendaDurationMonths());
    }

    /**
     * مقدار محاسبه‌شده را در ستون دیتابیس هم نگه می‌دارد تا داده‌های ذخیره‌شده
     * با الحاقیه‌های فعلی هم‌خوان بمانند.
     */
    public function syncContractEndDateWithAddendum(): void
    {
        $this->forceFill([
            'contract_end_date_with_addendum' => $this->addMonthsToJalali(
                $this->contract_end_date,
                (int) $this->addenda()->sum('duration'),
            ),
        ])->saveQuietly();
    }

    private function addMonthsToJalali(?string $date, int $months): ?string
    {
        if (! $date) {
            return null;
        }

        if ($months <= 0) {
            return $date;
        }

        try {
            return Verta::parse($date)->addMonths($months)->format('Y-m-d');
        } catch (Throwable) {
            return $date;
        }
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
