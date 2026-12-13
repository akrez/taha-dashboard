<?php

namespace App\Services;

use App\Enums\ActivityStatusEnum;
use App\Enums\CivilStatusEnum;
use App\Enums\ContractTypeEnum;
use App\Enums\CountryEnum;
use App\Enums\ProjectGroupEnum;
use App\Enums\ProvinceEnum;
use App\Models\Employer;
use App\Models\Project;
use App\Support\Digits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProjectService
{
    /**
     * Every project with its employer, for the management screen.
     *
     * با جستجوی اختیاری روی نام پروژه، کد داخلی سپهر و شماره قرارداد.
     */
    public function index(?string $search = null): Collection
    {
        $search = Digits::toEnglish(trim((string) $search));

        return Project::query()
            ->with(['employer', 'addenda'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('project_name', 'like', "%{$search}%")
                        ->orWhere('internal_code', 'like', "%{$search}%")
                        ->orWhere('contract_number', 'like', "%{$search}%");
                });
            })
            ->orderBy('project_name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Employers used by the project form.
     *
     * @return Collection<int, Employer>
     */
    public function options(): Collection
    {
        return Employer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Project
    {
        $project = Project::query()->create($data);
        $project->syncContractEndDateWithAddendum();

        return $project;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data): Project
    {
        $project->update($data);
        $project->syncContractEndDateWithAddendum();

        return $project;
    }

    /**
     * وضعیت پروژه در سیستم (فعال/غیرفعال) را بدون ارسال کل اطلاعات تغییر می‌دهد.
     */
    public function updateSystemStatus(Project $project, bool $isActive): Project
    {
        $project->update(['is_active' => $isActive]);

        return $project;
    }

    /**
     * داده‌های داشبورد مدیریتی (KPI).
     *
     * این متد تنها نقطهٔ ورود است و نتیجهٔ همهٔ متدهای protected زیر را
     * تجمیع می‌کند: نمودارها به‌همراه بخش «جزییات پروژه». بخش جزییات با
     * پارامترهای اختیاری «کشور» و «استان» فیلتر و با «صفحه» صفحه‌بندی
     * می‌شود (۱۰ پروژه در هر صفحه).
     *
     * @return array<string, mixed>
     */
    public function dashboardCharts(?string $country = null, ?string $province = null, int $perPage = 10): array
    {
        $country = CountryEnum::fromString((string) $country)?->name;
        $province = ProvinceEnum::fromString((string) $province)?->name;

        return [
            'projectsByGroup' => $this->projectsByGroupChart(),
            'projectsByStatus' => $this->projectsByStatusChart(),
            'projectsByCivil' => $this->projectsByCivilChart(),
            'projectsByContract' => $this->projectsByContractChart(),
            'projectsByActivity' => $this->projectsByActivityChart(),
            'topApprovedProjects' => $this->topApprovedProjectsChart(),
            'kpis' => $this->projectsKpis($country, $province),
            'filters' => $this->projectsFilterOptions(),
            'map' => $this->projectsMap($country),
            'projects' => $this->projectsList($country, $province, $perPage),
        ];
    }

    /**
     * تعداد پروژه‌های جاری هر گروه.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    protected function projectsByGroupChart(): array
    {
        $groupCounts = $this->activeProjectsQuery()
            ->where('activity_status', ActivityStatusEnum::InProgress->name)
            ->selectRaw('project_group, COUNT(*) as aggregate')
            ->groupBy('project_group')
            ->pluck('aggregate', 'project_group');

        $projectsByGroup = ['labels' => [], 'data' => []];
        foreach (ProjectGroupEnum::cases() as $group) {
            $projectsByGroup['labels'][] = $group->trans();
            $projectsByGroup['data'][] = (int) ($groupCounts[$group->name] ?? 0);
        }

        return $projectsByGroup;
    }

    /**
     * تعداد پروژه‌ها به تفکیک وضعیت فعالیت (به‌همراه وضعیت‌های خالی).
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    protected function projectsByStatusChart(): array
    {
        $statusCounts = $this->activeProjectsQuery()
            ->selectRaw('activity_status, COUNT(*) as aggregate')
            ->groupBy('activity_status')
            ->pluck('aggregate', 'activity_status');

        $projectsByStatus = ['labels' => [], 'data' => []];
        foreach (ActivityStatusEnum::cases() as $status) {
            $projectsByStatus['labels'][] = $status->trans();
            $projectsByStatus['data'][] = (int) ($statusCounts[$status->name] ?? 0);
        }

        // «خالی» یعنی پروژه‌هایی که وضعیت فعالیت آن‌ها ثبت نشده است.
        $projectsByStatus['labels'][] = 'خالی';
        $projectsByStatus['data'][] = (int) ($statusCounts[''] ?? 0);

        return $projectsByStatus;
    }

    /**
     * نمودار دایره‌ای: تعداد پروژه‌ها به تفکیک وضعیت عمرانی.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    protected function projectsByCivilChart(): array
    {
        $civilCounts = $this->activeProjectsQuery()
            ->selectRaw('is_civil, COUNT(*) as aggregate')
            ->groupBy('is_civil')
            ->pluck('aggregate', 'is_civil');

        $projectsByCivil = ['labels' => [], 'data' => []];
        foreach (CivilStatusEnum::cases() as $civilStatus) {
            $projectsByCivil['labels'][] = $civilStatus->trans();
            $projectsByCivil['data'][] = (int) ($civilCounts[$civilStatus->name] ?? 0);
        }

        return $projectsByCivil;
    }

    /**
     * نمودار دایره‌ای: نوع قراردادها.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    protected function projectsByContractChart(): array
    {
        $contractCounts = $this->activeProjectsQuery()
            ->selectRaw('contract_type, COUNT(*) as aggregate')
            ->groupBy('contract_type')
            ->pluck('aggregate', 'contract_type');

        $projectsByContract = ['labels' => [], 'data' => []];
        foreach (ContractTypeEnum::cases() as $type) {
            $projectsByContract['labels'][] = $type->trans();
            $projectsByContract['data'][] = (int) ($contractCounts[$type->name] ?? 0);
        }

        return $projectsByContract;
    }

    /**
     * نمودار دایره‌ای: پروژه‌های جاری در برابر غیر جاری.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    protected function projectsByActivityChart(): array
    {
        $activeTotal = $this->activeProjectsQuery()->count();
        $inProgress = $this->activeProjectsQuery()
            ->where('activity_status', ActivityStatusEnum::InProgress->name)
            ->count();

        return [
            'labels' => [ActivityStatusEnum::InProgress->trans(), 'غیر جاری'],
            'data' => [(int) $inProgress, (int) ($activeTotal - $inProgress)],
        ];
    }

    /**
     * ۱۰ پروژه فعال با بیشترین مجموع «قیمت تاییدی» صورت‌وضعیت‌ها.
     *
     * پروژه‌های بدون صورت‌وضعیت هم با مقدار صفر در نظر گرفته می‌شوند.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    protected function topApprovedProjectsChart(): array
    {
        $topApproved = Project::query()
            ->where('projects.is_active', true)
            ->leftJoin('statements', 'statements.project_id', '=', 'projects.id')
            ->leftJoin('statement_items', 'statement_items.statement_id', '=', 'statements.id')
            ->selectRaw('projects.project_name as project_name, COALESCE(SUM(statement_items.approved_price), 0) as approved_total')
            ->groupBy('projects.id', 'projects.project_name')
            ->orderByDesc('approved_total')
            ->orderBy('projects.id')
            ->limit(10)
            ->get();

        return [
            'labels' => $topApproved->pluck('project_name')->all(),
            'data' => $topApproved->pluck('approved_total')->map(fn ($total) => (int) $total)->all(),
        ];
    }

    /**
     * شاخص‌های کلیدی بخش جزییات پروژه (با اعمال فیلترها).
     *
     * @return array<string, int>
     */
    protected function projectsKpis(?string $country, ?string $province): array
    {
        $filtered = fn () => $this->activeProjects($country, $province);

        return [
            'total_projects' => (int) $filtered()->count(),
            'total_amount_rials' => (int) $filtered()->sum('initial_amount_rials')
                + (int) $filtered()->join('addenda', 'addenda.project_id', '=', 'projects.id')
                    ->sum('addenda.amount_rials'),
            'in_progress' => (int) $filtered()
                ->where('activity_status', ActivityStatusEnum::InProgress->name)
                ->count(),
            'final_delivery' => (int) $filtered()
                ->where('activity_status', ActivityStatusEnum::FinalDelivery->name)
                ->count(),
        ];
    }

    /**
     * گزینه‌های فیلتر کشور و استان: فقط کشورها/استان‌های دارای پروژهٔ فعال.
     *
     * یک کوئری ساده بر اساس کشور و استان گروه می‌شود و از همان نتیجه هر دو
     * فهرست ساخته می‌شود. این گزینه‌ها مستقل از فیلترهای فعلی هستند تا کاربر
     * بتواند فیلتر را عوض کند.
     *
     * @return array{countries: array<int, array<string, string>>, provinces: array<int, array<string, string>>}
     */
    protected function projectsFilterOptions(): array
    {
        $groups = Project::query()
            ->where('is_active', true)
            ->select('country', 'province')
            ->groupBy('country', 'province')
            ->get();

        // از همان نتیجهٔ گروه‌بندی، کشورها و کشورِ هر استان را درمی‌آوریم.
        $usedCountries = [];
        $provinceCountries = [];

        foreach ($groups as $group) {
            $countryName = $group->country?->name;
            $provinceName = $group->province?->name;

            if ($countryName) {
                $usedCountries[$countryName] = true;
            }

            if ($provinceName && empty($provinceCountries[$provinceName])) {
                $provinceCountries[$provinceName] = $countryName;
            }
        }

        $countries = [];
        foreach (CountryEnum::cases() as $case) {
            if (isset($usedCountries[$case->name])) {
                $countries[] = ['value' => $case->name, 'label' => $case->trans()];
            }
        }

        $provinces = [];
        foreach (ProvinceEnum::cases() as $case) {
            if (array_key_exists($case->name, $provinceCountries)) {
                $provinces[] = [
                    'value' => $case->name,
                    'label' => $case->trans(),
                    'country' => $provinceCountries[$case->name],
                ];
            }
        }

        return [
            'countries' => $countries,
            'provinces' => $provinces,
        ];
    }

    /**
     * شمارش پروژه‌های هر استان برای روشن‌کردن استان‌ها روی نقشه.
     *
     * فیلتر استان عمداً اعمال نمی‌شود تا با انتخاب یک استان، بقیهٔ
     * استان‌های همان کشور هم روشن و قابل‌کلیک بمانند و کاربر بتواند
     * فیلتر را از روی نقشه عوض کند. فیلتر کشور اعمال می‌شود تا نقشه به
     * کشور انتخاب‌شده محدود بماند.
     *
     * کلیدها بر اساس نام فارسی استان هستند تا با دادهٔ نقشه هم‌خوان باشند.
     * استان‌هایی که پروژه‌شان کشور ثبت‌شده ندارد هم شمرده می‌شوند تا از
     * نقشه جا نیفتند (فقط وقتی فیلتر کشور خالی است دیده می‌شوند).
     *
     * @return array{counts: array<string, int>, max: int}
     */
    protected function projectsMap(?string $country): array
    {
        $provinceCounts = $this->activeProjects($country, null)
            ->whereNotNull('province')
            ->selectRaw('province, COUNT(*) as aggregate')
            ->groupBy('province')
            ->pluck('aggregate', 'province');

        $mapCounts = [];
        foreach ($provinceCounts as $provinceName => $aggregate) {
            $case = ProvinceEnum::fromString($provinceName);

            if ($case) {
                $mapCounts[$case->trans()] = (int) $aggregate;
            }
        }

        return [
            'counts' => $mapCounts,
            'max' => $mapCounts ? max($mapCounts) : 0,
        ];
    }

    /**
     * فهرست صفحه‌بندی‌شدهٔ پروژه‌های فعال سیستمی برای جدول جزییات پروژه.
     *
     * ترتیب: تاریخ خاتمه با الحاقیه به‌صورت صعودی و پروژه‌های بدون تاریخ در انتها.
     *
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    protected function projectsList(?string $country, ?string $province, int $perPage)
    {
        return $this->activeProjects($country, $province)
            ->with(['employer', 'addenda'])
            ->orderByRaw('contract_end_date_with_addendum IS NULL')
            ->orderBy('contract_end_date_with_addendum')
            ->orderBy('projects.id')
            ->paginate($perPage);
    }

    /**
     * کوئری پایهٔ پروژه‌های فعال سیستمی.
     *
     * @return Builder<Project>
     */
    protected function activeProjectsQuery(): Builder
    {
        return Project::query()->where('is_active', true);
    }

    /**
     * کوئری پروژه‌های فعال سیستمی با اعمال فیلترهای کشور و استان.
     *
     * @return Builder<Project>
     */
    protected function activeProjects(?string $country, ?string $province): Builder
    {
        return $this->activeProjectsQuery()
            ->when($country, fn ($query) => $query->where('country', $country))
            ->when($province, fn ($query) => $query->where('province', $province));
    }
}
