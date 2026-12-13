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
            ->assertJsonPath('filters.countries', [
                ['value' => CountryEnum::IRN->name, 'label' => CountryEnum::IRN->trans()],
                ['value' => CountryEnum::IRQ->name, 'label' => CountryEnum::IRQ->trans()],
            ])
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

    public function test_projects_overview_applies_country_and_province_filters(): void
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

        // فیلتر کشور: فقط پروژه‌های ایران و نقشه فقط استان‌های ایران.
        $iran = $this->getJson('/api/dashboard-charts?country=IRN');
        $iran->assertOk()
            ->assertJsonPath('kpis.total_projects', 2)
            ->assertJsonPath('map.counts.'.ProvinceEnum::THR->trans(), 1)
            ->assertJsonPath('map.counts.'.ProvinceEnum::ESF->trans(), 1)
            ->assertJsonMissingPath('map.counts.'.ProvinceEnum::KRB->trans());

        // فیلتر استان نباید بقیهٔ استان‌های همان کشور را از نقشه حذف کند
        // تا کاربر بتواند فیلتر را از روی نقشه عوض کند.
        $iranProvince = $this->getJson('/api/dashboard-charts?country=IRN&province=THR');
        $iranProvince->assertOk()
            ->assertJsonPath('kpis.total_projects', 1)
            ->assertJsonPath('projects.data.0.province', ProvinceEnum::THR->name)
            ->assertJsonPath('map.counts.'.ProvinceEnum::THR->trans(), 1)
            ->assertJsonPath('map.counts.'.ProvinceEnum::ESF->trans(), 1);

        // فیلتر استان به‌تنهایی (بدون کشور) هم باید جدول را محدود کند.
        $iraqProvince = $this->getJson('/api/dashboard-charts?province=KRB');
        $iraqProvince->assertOk()
            ->assertJsonPath('kpis.total_projects', 1)
            ->assertJsonPath('projects.data.0.province', ProvinceEnum::KRB->name);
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
            ->assertJsonPath('map.counts.'.ProvinceEnum::KRN->trans(), 1)
            // چون هیچ پروژه‌ای کشور ندارد، فهرست کشورها خالی است.
            ->assertJsonPath('filters.countries', []);

        $kerman = collect($response->json('filters.provinces'))
            ->firstWhere('value', ProvinceEnum::KRN->name);

        $this->assertNotNull($kerman);
        $this->assertNull($kerman['country']);
    }
}
