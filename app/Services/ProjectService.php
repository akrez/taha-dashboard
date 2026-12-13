<?php

namespace App\Services;

use App\Enums\ActivityStatusEnum;
use App\Enums\CivilStatusEnum;
use App\Enums\ContractTypeEnum;
use App\Enums\ProjectGroupEnum;
use App\Models\Employer;
use App\Models\Project;
use App\Support\Digits;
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
     * داده‌های نمودارهای داشبورد مدیریتی.
     *
     * هر دو نمودار فقط پروژه‌های فعال سیستمی را در نظر می‌گیرند و همه‌ی
     * گروه‌ها/وضعیت‌ها حتی با مقدار صفر بازگردانده می‌شوند تا نمودار در
     * ابتدا خالی به نظر نرسد.
     *
     * @return array<string, array{labels: array<int, string>, data: array<int, int>}>
     */
    public function dashboardCharts(): array
    {
        $groupCounts = Project::query()
            ->where('is_active', true)
            ->where('activity_status', ActivityStatusEnum::InProgress->name)
            ->selectRaw('project_group, COUNT(*) as aggregate')
            ->groupBy('project_group')
            ->pluck('aggregate', 'project_group');

        $projectsByGroup = ['labels' => [], 'data' => []];
        foreach (ProjectGroupEnum::cases() as $group) {
            $projectsByGroup['labels'][] = $group->trans();
            $projectsByGroup['data'][] = (int) ($groupCounts[$group->name] ?? 0);
        }

        $statusCounts = Project::query()
            ->where('is_active', true)
            ->selectRaw('activity_status, COUNT(*) as aggregate')
            ->groupBy('activity_status')
            ->pluck('aggregate', 'activity_status');

        $statusOrder = ActivityStatusEnum::cases();

        $projectsByStatus = ['labels' => [], 'data' => []];
        foreach ($statusOrder as $status) {
            $projectsByStatus['labels'][] = $status->trans();
            $projectsByStatus['data'][] = (int) ($statusCounts[$status->name] ?? 0);
        }

        // «خالی» یعنی پروژه‌هایی که وضعیت فعالیت آن‌ها ثبت نشده است.
        $projectsByStatus['labels'][] = 'خالی';
        $projectsByStatus['data'][] = (int) ($statusCounts[''] ?? 0);

        // نمودار دایره‌ای ۱: تعداد پروژه‌ها به تفکیک وضعیت عمرانی (بدون در نظر گرفتن مقدارهای خالی)
        $civilCounts = Project::query()
            ->where('is_active', true)
            ->selectRaw('is_civil, COUNT(*) as aggregate')
            ->groupBy('is_civil')
            ->pluck('aggregate', 'is_civil');

        $projectsByCivil = ['labels' => [], 'data' => []];
        foreach (CivilStatusEnum::cases() as $civilStatus) {
            $projectsByCivil['labels'][] = $civilStatus->trans();
            $projectsByCivil['data'][] = (int) ($civilCounts[$civilStatus->name] ?? 0);
        }

        // نمودار دایره‌ای ۲: نوع قراردادها
        $contractCounts = Project::query()
            ->where('is_active', true)
            ->selectRaw('contract_type, COUNT(*) as aggregate')
            ->groupBy('contract_type')
            ->pluck('aggregate', 'contract_type');

        $projectsByContract = ['labels' => [], 'data' => []];
        foreach (ContractTypeEnum::cases() as $type) {
            $projectsByContract['labels'][] = $type->trans();
            $projectsByContract['data'][] = (int) ($contractCounts[$type->name] ?? 0);
        }

        // نمودار دایره‌ای ۳: جاری / غیرجاری
        $activeTotal = Project::query()->where('is_active', true)->count();
        $inProgress = Project::query()
            ->where('is_active', true)
            ->where('activity_status', ActivityStatusEnum::InProgress->name)
            ->count();

        $projectsByActivity = [
            'labels' => [ActivityStatusEnum::InProgress->trans(), 'غیر جاری'],
            'data' => [(int) $inProgress, (int) ($activeTotal - $inProgress)],
        ];

        // ۱۰ پروژه فعال با بیشترین مجموع «قیمت تاییدی» صورت‌وضعیت‌ها.
        // پروژه‌های بدون صورت‌وضعیت هم با مقدار صفر در نظر گرفته می‌شوند.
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

        $topApprovedProjects = [
            'labels' => $topApproved->pluck('project_name')->all(),
            'data' => $topApproved->pluck('approved_total')->map(fn ($total) => (int) $total)->all(),
        ];

        return [
            'projectsByGroup' => $projectsByGroup,
            'projectsByStatus' => $projectsByStatus,
            'projectsByCivil' => $projectsByCivil,
            'projectsByContract' => $projectsByContract,
            'projectsByActivity' => $projectsByActivity,
            'topApprovedProjects' => $topApprovedProjects,
        ];
    }
}
