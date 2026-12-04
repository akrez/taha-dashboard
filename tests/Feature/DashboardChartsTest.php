<?php

namespace Tests\Feature;

use App\Enums\ActivityStatusEnum;
use App\Enums\ProjectGroupEnum;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_charts_return_active_project_counts(): void
    {
        // دو پروژه جاری و فعال در گروه ابنیه
        Project::factory()->count(2)->create([
            'project_group' => ProjectGroupEnum::Building,
            'activity_status' => ActivityStatusEnum::InProgress,
            'is_active' => true,
        ]);

        // یک پروژه جاری و فعال در گروه مترویی
        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Metro,
            'activity_status' => ActivityStatusEnum::InProgress,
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
            'is_active' => true,
        ]);

        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Metro,
            'activity_status' => ActivityStatusEnum::TemporaryDelivery,
            'is_active' => true,
        ]);

        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Studies,
            'activity_status' => ActivityStatusEnum::NotDelivered,
            'is_active' => true,
        ]);

        // پروژه بدون وضعیت فعالیت => ستون «خالی»
        Project::factory()->create([
            'project_group' => ProjectGroupEnum::Studies,
            'activity_status' => null,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/dashboard-charts');

        $response->assertOk()
            ->assertJsonPath(
                'projectsByGroup.labels',
                array_map(fn (ProjectGroupEnum $group) => $group->trans(), ProjectGroupEnum::cases()),
            )
            ->assertJsonPath('projectsByGroup.data', [0, 0, 2, 0, 1, 0, 0])
            ->assertJsonPath('projectsByStatus.labels', [
                ActivityStatusEnum::InProgress->trans(),
                ActivityStatusEnum::FinalDelivery->trans(),
                ActivityStatusEnum::TemporaryDelivery->trans(),
                ActivityStatusEnum::NotDelivered->trans(),
                'خالی',
            ])
            ->assertJsonPath('projectsByStatus.data', [3, 1, 1, 1, 1]);
    }
}
