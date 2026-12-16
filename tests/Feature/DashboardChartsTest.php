<?php

namespace Tests\Feature;

use App\Enums\ActivityStatusEnum;
use App\Enums\CivilStatusEnum;
use App\Enums\ContractTypeEnum;
use App\Enums\ProjectGroupEnum;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_charts_return_active_project_counts(): void
    {
        // دو پروژه جاری و فعال در گروه ابنیه (عمرانی، DI)
        Project::factory()->count(2)->create([
            'project_group' => ProjectGroupEnum::Building,
            'activity_status' => ActivityStatusEnum::InProgress,
            'is_civil' => CivilStatusEnum::Civil,
            'contract_type' => ContractTypeEnum::DI,
            'is_active' => true,
        ]);

        // یک پروژه جاری و فعال در گروه مترویی (عمرانی، GH)
        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Metro,
            'activity_status' => ActivityStatusEnum::InProgress,
            'is_civil' => CivilStatusEnum::Civil,
            'contract_type' => ContractTypeEnum::GH,
            'is_active' => true,
        ]);

        // پروژه غیرفعال سیستمی نباید در هیچ نموداری شمرده شود
        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Building,
            'activity_status' => ActivityStatusEnum::InProgress,
            'is_active' => false,
        ]);

        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Building,
            'activity_status' => ActivityStatusEnum::FinalDelivery,
            'is_civil' => CivilStatusEnum::NonCivil,
            'contract_type' => ContractTypeEnum::GHD,
            'is_active' => true,
        ]);

        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Metro,
            'activity_status' => ActivityStatusEnum::TemporaryDelivery,
            'is_civil' => CivilStatusEnum::NonCivil,
            'contract_type' => ContractTypeEnum::DI,
            'is_active' => true,
        ]);

        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Studies,
            'activity_status' => ActivityStatusEnum::NotDelivered,
            'is_civil' => CivilStatusEnum::NonCivil,
            'contract_type' => ContractTypeEnum::GH,
            'is_active' => true,
        ]);

        // پروژه بدون وضعیت فعالیت => ستون «خالی»
        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Studies,
            'activity_status' => null,
            'is_civil' => CivilStatusEnum::NonCivil,
            'contract_type' => ContractTypeEnum::GHD,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/dashboard-charts');

        $response->assertOk()
            ->assertJsonPath(
                'projectsByGroup.labels',
                array_map(fn (ProjectGroupEnum $group) => $group->trans(), ProjectGroupEnum::cases()),
            )
            ->assertJsonPath('projectsByGroup.data', [0, 0, 2, 0, 1, 0, 0, 0])
            ->assertJsonPath('projectsByStatus.labels', [
                ActivityStatusEnum::InProgress->trans(),
                ActivityStatusEnum::FinalDelivery->trans(),
                ActivityStatusEnum::TemporaryDelivery->trans(),
                ActivityStatusEnum::TerminatedByEmployer->trans(),
                ActivityStatusEnum::TerminatedByContractorAndEmployer->trans(),
                ActivityStatusEnum::TerminatedExploitedNotDelivered->trans(),
                ActivityStatusEnum::NotDelivered->trans(),
                'خالی',
            ])
            ->assertJsonPath('projectsByStatus.data', [3, 1, 1, 0, 0, 0, 1, 1])
            // نمودار دایره‌ای وضعیت عمرانی (سه حالت، فقط پروژه‌های فعال)
            ->assertJsonPath(
                'projectsByCivil.labels',
                array_map(fn (CivilStatusEnum $status) => $status->trans(), CivilStatusEnum::cases()),
            )
            ->assertJsonPath('projectsByCivil.data', [3, 4, 0])
            // نمودار دایره‌ای نوع قراردادها
            ->assertJsonPath(
                'projectsByContract.labels',
                array_map(fn (ContractTypeEnum $type) => $type->trans(), ContractTypeEnum::cases()),
            )
            ->assertJsonPath('projectsByContract.data', [3, 2, 2, 0])
            // نمودار دایره‌ای جاری / غیر جاری
            ->assertJsonPath('projectsByActivity.labels', [
                ActivityStatusEnum::InProgress->trans(),
                'غیر جاری',
            ])
            ->assertJsonPath('projectsByActivity.data', [3, 4]);
    }
}
