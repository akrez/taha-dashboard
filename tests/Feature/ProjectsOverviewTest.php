<?php

namespace Tests\Feature;

use App\Enums\ActivityStatusEnum;
use App\Enums\CountryEnum;
use App\Enums\ProvinceEnum;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectsOverviewTest extends TestCase
{
    use RefreshDatabase;

    private function makeProject(array $attributes, int $addendumRials = 0): Project
    {
        $project = Project::factory()->create($attributes);

        if ($addendumRials > 0) {
            $project->addenda()->create([
                'number' => 1,
                'amount_rials' => $addendumRials,
            ]);
        }

        return $project;
    }

    public function test_projects_overview_returns_kpis_filters_map_and_paginated_rows(): void
    {
        // جاری، تهران، مبلغ اولیه ۲ میلیارد + الحاقیه ۱ میلیارد = ۳ میلیارد
        $this->makeProject([
            'project_name' => 'پروژه تهران الف',
            'country' => CountryEnum::IRN,
            'province' => ProvinceEnum::THR,
            'activity_status' => ActivityStatusEnum::InProgress,
            'initial_amount_rials' => 2_000_000_000,
            'contract_end_date_with_addendum' => '1403-05-01',
            'is_active' => true,
        ], 1_000_000_000);

        // خاتمه‌یافته (K1)، تهران، تاریخ قدیمی‌تر
        $this->makeProject([
            'project_name' => 'پروژه تهران ب',
            'country' => CountryEnum::IRN,
            'province' => ProvinceEnum::THR,
            'activity_status' => ActivityStatusEnum::FinalDelivery,
            'initial_amount_rials' => 5_000_000_000,
            'contract_end_date_with_addendum' => '1403-01-01',
            'is_active' => true,
        ]);

        // جاری، خوزستان، بدون تاریخ خاتمه
        $this->makeProject([
            'project_name' => 'پروژه خوزستان',
            'country' => CountryEnum::IRN,
            'province' => ProvinceEnum::KHZ,
            'activity_status' => ActivityStatusEnum::InProgress,
            'initial_amount_rials' => 1_000_000_000,
            'contract_end_date_with_addendum' => null,
            'is_active' => true,
        ]);

        // جاری، کربلا (عراق)
        $this->makeProject([
            'project_name' => 'پروژه کربلا',
            'country' => CountryEnum::IRQ,
            'province' => ProvinceEnum::KRB,
            'activity_status' => ActivityStatusEnum::InProgress,
            'initial_amount_rials' => 4_000_000_000,
            'contract_end_date_with_addendum' => '1403-03-10',
            'is_active' => true,
        ]);

        // پروژهٔ غیرفعال سیستمی باید در همهٔ بخش‌ها نادیده گرفته شود
        $this->makeProject([
            'project_name' => 'پروژه غیرفعال',
            'country' => CountryEnum::IRN,
            'province' => ProvinceEnum::THR,
            'activity_status' => ActivityStatusEnum::InProgress,
            'initial_amount_rials' => 9_000_000_000,
            'contract_end_date_with_addendum' => '1402-01-01',
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/dashboard-charts');

        $response->assertOk()
            ->assertJsonPath('kpis.total_projects', 4)
            ->assertJsonPath('kpis.total_amount_rials', 13_000_000_000)
            ->assertJsonPath('kpis.in_progress', 3)
            ->assertJsonPath('kpis.final_delivery', 1)
            ->assertJsonPath('map.counts.'.ProvinceEnum::THR->trans(), 2)
            ->assertJsonPath('map.counts.'.ProvinceEnum::KHZ->trans(), 1)
            ->assertJsonPath('map.counts.'.ProvinceEnum::KRB->trans(), 1)
            ->assertJsonPath('map.max', 2)
            ->assertJsonPath('projects.meta.per_page', 10)
            ->assertJsonPath('projects.meta.total', 4)
            // مرتب‌سازی صعودی بر اساس تاریخ خاتمه با الحاقیه و پروژهٔ بدون تاریخ در انتها
            ->assertJsonPath('projects.data.0.project_name', 'پروژه تهران ب')
            ->assertJsonPath('projects.data.1.project_name', 'پروژه کربلا')
            ->assertJsonPath('projects.data.2.project_name', 'پروژه تهران الف')
            ->assertJsonPath('projects.data.3.project_name', 'پروژه خوزستان');

        $this->assertContains(
            ProvinceEnum::KRB->trans(),
            collect($response->json('filters.provinces'))->pluck('label')->all(),
        );
    }

    public function test_projects_overview_applies_province_filter(): void
    {
        $this->makeProject([
            'country' => CountryEnum::IRN,
            'province' => ProvinceEnum::THR,
            'activity_status' => ActivityStatusEnum::InProgress,
            'initial_amount_rials' => 1_000_000_000,
            'is_active' => true,
        ]);

        $this->makeProject([
            'country' => CountryEnum::IRN,
            'province' => ProvinceEnum::ESF,
            'activity_status' => ActivityStatusEnum::InProgress,
            'initial_amount_rials' => 1_500_000_000,
            'is_active' => true,
        ]);

        $this->makeProject([
            'country' => CountryEnum::IRQ,
            'province' => ProvinceEnum::KRB,
            'activity_status' => ActivityStatusEnum::InProgress,
            'initial_amount_rials' => 2_000_000_000,
            'is_active' => true,
        ]);

        // فیلتر استان نباید بقیهٔ استان‌ها را از نقشه حذف کند تا کاربر
        // بتواند فیلتر را از روی نقشه تغییر دهد.
        $response = $this->getJson('/api/dashboard-charts?province=THR');

        $response->assertOk()
            ->assertJsonPath('kpis.total_projects', 1)
            ->assertJsonPath('projects.data.0.province', ProvinceEnum::THR->name)
            ->assertJsonPath('map.counts.'.ProvinceEnum::THR->trans(), 1)
            ->assertJsonPath('map.counts.'.ProvinceEnum::ESF->trans(), 1)
            ->assertJsonPath('map.counts.'.ProvinceEnum::KRB->trans(), 1);
    }

    public function test_projects_overview_supports_multiple_province_filters(): void
    {
        foreach ([ProvinceEnum::THR, ProvinceEnum::ESF, ProvinceEnum::KHZ] as $index => $province) {
            $this->makeProject([
                'country' => CountryEnum::IRN,
                'province' => $province,
                'activity_status' => ActivityStatusEnum::InProgress,
                'initial_amount_rials' => ($index + 1) * 1_000_000_000,
                'is_active' => true,
            ]);
        }

        // آرایه‌ای از استان‌ها باید هم‌زمان اعمال شود.
        $response = $this->getJson('/api/dashboard-charts?provinces[]=THR&provinces[]=ESF');

        $response->assertOk()
            ->assertJsonPath('kpis.total_projects', 2)
            ->assertJsonPath('kpis.total_amount_rials', 3_000_000_000)
            ->assertJsonPath('projects.meta.total', 2);

        $this->assertEqualsCanonicalizing(
            [ProvinceEnum::THR->name, ProvinceEnum::ESF->name],
            collect($response->json('projects.data'))->pluck('province')->all(),
        );

        // نقشه نباید با فیلتر استان محدود شود تا بقیهٔ استان‌ها قابل انتخاب بمانند.
        $response->assertJsonPath('map.counts.'.ProvinceEnum::KHZ->trans(), 1);

        // فرم رشته‌ای جداشده با کاما هم پشتیبانی می‌شود.
        $this->getJson('/api/dashboard-charts?province=THR,ESF')
            ->assertOk()
            ->assertJsonPath('kpis.total_projects', 2);
    }

    public function test_province_without_country_appears_in_filters_and_map(): void
    {
        $this->makeProject([
            'country' => null,
            'province' => ProvinceEnum::KRN,
            'activity_status' => ActivityStatusEnum::InProgress,
            'initial_amount_rials' => 1_000_000_000,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/dashboard-charts');

        $response->assertOk()
            ->assertJsonPath('map.counts.'.ProvinceEnum::KRN->trans(), 1);

        $kerman = collect($response->json('filters.provinces'))
            ->firstWhere('value', ProvinceEnum::KRN->name);

        $this->assertNotNull($kerman);
    }
}
