<?php

namespace App\Services;

use App\Enums\ActivityStatusEnum;
use App\Enums\CivilStatusEnum;
use App\Enums\ContractTypeEnum;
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
                        ->orWhere('short_name', 'like', "%{$search}%")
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
     * فهرست اختیاری «استان‌ها» فیلتر و با «صفحه» صفحه‌بندی می‌شود
     * (۱۰ پروژه در هر صفحه).
     *
     * @param  array<int, string>  $provinces
     * @param  array{search?: string, groups?: array<int, string>, statuses?: array<int, string>}  $filters
     * @return array<string, mixed>
     */
    public function dashboardCharts(array $provinces = [], int $perPage = 10, array $filters = []): array
    {
        $provinces = $this->normalizeProvinces($provinces);
        $filters = $this->normalizeFilters($filters);

        return [
            'projectsByGroup' => $this->projectsByGroupChart(),
            'projectsByStatus' => $this->projectsByStatusChart(),
            'projectsByCivil' => $this->projectsByCivilChart(),
            'projectsByContract' => $this->projectsByContractChart(),
            'projectsByActivity' => $this->projectsByActivityChart(),
            'topApprovedProjects' => $this->topApprovedProjectsChart(),
            'kpis' => $this->projectsKpis($provinces, $filters),
            'filters' => $this->projectsFilterOptions(),
            'map' => $this->projectsMap(),
            'projects' => $this->projectsList($provinces, $perPage, $filters),
        ];
    }

    /**
     * فیلترهای جستجو، گروه و وضعیت را نرمال‌سازی می‌کند.
     *
     * @param  array<string, mixed>  $filters
     * @return array{search: string, groups: array<int, string>, statuses: array<int, string>}
     */
    protected function normalizeFilters(array $filters): array
    {
        $search = Digits::toEnglish(trim((string) ($filters['search'] ?? '')));

        $groups = collect($filters['groups'] ?? [])
            ->map(fn ($group) => ProjectGroupEnum::fromString((string) $group)?->name)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $statuses = collect($filters['statuses'] ?? [])
            ->map(fn ($status) => ActivityStatusEnum::fromString((string) $status)?->name)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return [
            'search' => $search,
            'groups' => $groups,
            'statuses' => $statuses,
        ];
    }

    /**
     * نام‌های معتبر استان را از ورودی (نام انگلیسی یا فارسی) یکتا می‌کند.
     *
     * @param  array<int, mixed>  $provinces
     * @return array<int, string>
     */
    protected function normalizeProvinces(array $provinces): array
    {
        return collect($provinces)
            ->map(fn ($province) => ProvinceEnum::fromString((string) $province)?->name)
            ->filter()
            ->unique()
            ->values()
            ->all();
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
     * شاخص‌های کلیدی بخش جزییات پروژه (با اعمال فیلتر استان‌ها).
     *
     * @param  array<int, string>  $provinces
     * @param  array{search: string, groups: array<int, string>, statuses: array<int, string>}  $filters
     * @return array<string, int>
     */
    protected function projectsKpis(array $provinces, array $filters = []): array
    {
        $filtered = fn () => $this->activeProjects($provinces, $filters);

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
     * گزینه‌های فیلتر استان: فقط استان‌های دارای پروژهٔ فعال.
     *
     * این گزینه‌ها مستقل از فیلترهای فعلی هستند تا کاربر بتواند فیلتر را
     * عوض کند. کشور در این فهرست لازم نیست چون فیلتر کشور حذف شده است.
     *
     * @return array{provinces: array<int, array<string, string>>, groups: array<int, array<string, string>>, statuses: array<int, array<string, string>>}
     */
    protected function projectsFilterOptions(): array
    {
        $usedProvinces = Project::query()
            ->where('is_active', true)
            ->whereNotNull('province')
            ->select('province')
            ->groupBy('province')
            ->get()
            ->map(fn ($project) => $project->province?->name)
            ->filter()
            ->flip();

        $provinces = [];
        foreach (ProvinceEnum::cases() as $case) {
            if ($usedProvinces->has($case->name)) {
                $provinces[] = [
                    'value' => $case->name,
                    'label' => $case->trans(),
                ];
            }
        }

        return [
            'provinces' => $provinces,
            'groups' => array_map(fn (ProjectGroupEnum $group) => [
                'value' => $group->name,
                'label' => $group->trans(),
            ], ProjectGroupEnum::cases()),
            'statuses' => array_map(fn (ActivityStatusEnum $status) => [
                'value' => $status->name,
                'label' => $status->trans(),
            ], ActivityStatusEnum::cases()),
        ];
    }

    /**
     * شمارش پروژه‌های هر استان برای روشن‌کردن استان‌ها روی نقشه.
     *
     * فیلتر استان عمداً اعمال نمی‌شود تا با انتخاب یک یا چند استان، بقیهٔ
     * استان‌ها هم روشن و قابل‌کلیک بمانند و کاربر بتواند فیلتر را از روی
     * نقشه تغییر دهد.
     *
     * کلیدها بر اساس نام فارسی استان هستند تا با دادهٔ نقشه هم‌خوان باشند.
     *
     * @return array{counts: array<string, int>, max: int}
     */
    protected function projectsMap(): array
    {
        $provinceCounts = $this->activeProjectsQuery()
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
     * @param  array<int, string>  $provinces
     * @param  array{search: string, groups: array<int, string>, statuses: array<int, string>}  $filters
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    protected function projectsList(array $provinces, int $perPage, array $filters = [])
    {
        return $this->activeProjects($provinces, $filters)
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
     * کوئری پروژه‌های فعال سیستمی با اعمال فیلترهای استان، جستجو، گروه و وضعیت.
     *
     * @param  array<int, string>  $provinces
     * @param  array{search?: string, groups?: array<int, string>, statuses?: array<int, string>}  $filters
     * @return Builder<Project>
     */
    protected function activeProjects(array $provinces = [], array $filters = []): Builder
    {
        $search = (string) ($filters['search'] ?? '');
        $groups = $filters['groups'] ?? [];
        $statuses = $filters['statuses'] ?? [];

        return $this->activeProjectsQuery()
            ->when($provinces !== [], fn ($query) => $query->whereIn('province', $provinces))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('project_name', 'like', "%{$search}%")
                        ->orWhere('short_name', 'like', "%{$search}%")
                        ->orWhere('internal_code', 'like', "%{$search}%")
                        ->orWhere('contract_number', 'like', "%{$search}%");
                });
            })
            ->when($groups !== [], fn ($query) => $query->whereIn('project_group', $groups))
            ->when($statuses !== [], fn ($query) => $query->whereIn('activity_status', $statuses));
    }
}
