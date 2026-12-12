<?php

namespace Tests\Feature;

use App\Enums\ActivityStatusEnum;
use App\Enums\PermissionEnum;
use App\Enums\ProjectGroupEnum;
use App\Enums\StatementItemTypeEnum;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectExportService;
use App\Services\RbacService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ProjectInternalCodeAndZwnjTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('fa');

        $permission = RbacService::new()->findOrCreatePermission(PermissionEnum::Project->name);

        $this->user = User::factory()->create(['project_id' => null]);
        $this->user->givePermissionTo($permission);

        Sanctum::actingAs($this->user, [], 'api');
    }

    public function test_api_accepts_seven_to_nine_digit_internal_codes_and_rejects_others(): void
    {
        foreach (['1234567', '12345678', '123456789'] as $index => $code) {
            $this->postJson('/api/projects', [
                'internal_code' => $code,
                'project_name' => "پروژه {$index}",
                'contract_number' => "CT-{$code}",
                'activity_status' => ActivityStatusEnum::InProgress->name,
            ])->assertCreated()->assertJsonPath('data.internal_code', $code);
        }

        foreach (['123456', '1234567890'] as $invalidCode) {
            $this->postJson('/api/projects', [
                'internal_code' => $invalidCode,
                'project_name' => 'پروژه نامعتبر',
                'contract_number' => "CT-{$invalidCode}",
                'activity_status' => ActivityStatusEnum::InProgress->name,
            ])->assertStatus(422)->assertJsonValidationErrors('internal_code');
        }

        $project = Project::query()->where('internal_code', '1234567')->firstOrFail();

        $this->putJson("/api/projects/{$project->id}", [
            'internal_code' => '987654321',
            'project_name' => 'پروژه ویرایش شده',
            'contract_number' => 'CT-UPDATED',
            'activity_status' => ActivityStatusEnum::InProgress->name,
        ])->assertOk()->assertJsonPath('data.internal_code', '987654321');
    }

    public function test_internal_code_unique_constraint_remains_enforced_after_length_migration(): void
    {
        Project::factory()->create(['internal_code' => '123456789']);

        $this->expectException(QueryException::class);

        Project::factory()->create(['internal_code' => '123456789']);
    }

    public function test_import_accepts_seven_to_nine_digit_codes_and_all_road_railway_variants(): void
    {
        $headings = app(ProjectExportService::class)->headings();

        $rows = [
            $this->buildRow([
                'project_name' => 'پروژه ۷ رقمی',
                'internal_code' => '1234567',
                'contract_number' => 'CT-7',
                'project_group' => 'راه و راه آهن',
                'activity_status' => ActivityStatusEnum::InProgress->trans(),
            ]),
            $this->buildRow([
                'project_name' => 'پروژه ۸ رقمی',
                'internal_code' => '12345678',
                'contract_number' => 'CT-8',
                'project_group' => "راه و راه\u{200C}آهن",
                'activity_status' => ActivityStatusEnum::InProgress->trans(),
            ]),
            $this->buildRow([
                'project_name' => 'پروژه ۹ رقمی',
                'internal_code' => '۱۲۳۴۵۶۷۸۹',
                'contract_number' => 'CT-9',
                'project_group' => 'راه و راهآهن',
                'activity_status' => ActivityStatusEnum::InProgress->trans(),
            ]),
        ];

        $file = $this->makeExcelFile($headings, $rows);

        $this->postJson('/api/projects/import', ['file' => $file])
            ->assertOk()
            ->assertJsonPath('data.total_rows', 3)
            ->assertJsonPath('data.created_projects', 3);

        $this->assertDatabaseHas('projects', [
            'internal_code' => '1234567',
            'project_group' => ProjectGroupEnum::RoadRailway->name,
        ]);
        $this->assertDatabaseHas('projects', [
            'internal_code' => '12345678',
            'project_group' => ProjectGroupEnum::RoadRailway->name,
        ]);
        $this->assertDatabaseHas('projects', [
            'internal_code' => '123456789',
            'project_group' => ProjectGroupEnum::RoadRailway->name,
        ]);
    }

    public function test_import_rejects_out_of_range_and_duplicate_seven_or_nine_digit_codes(): void
    {
        $headings = app(ProjectExportService::class)->headings();

        $rows = [
            $this->buildRow([
                'project_name' => 'کد ۷ رقمی اول',
                'internal_code' => '1234567',
                'contract_number' => 'CT-1',
                'activity_status' => ActivityStatusEnum::InProgress->trans(),
            ]),
            $this->buildRow([
                'project_name' => 'کد ۷ رقمی تکراری',
                'internal_code' => '1234567',
                'contract_number' => 'CT-2',
                'activity_status' => ActivityStatusEnum::InProgress->trans(),
            ]),
            $this->buildRow([
                'project_name' => 'کد ۹ رقمی اول',
                'internal_code' => '123456789',
                'contract_number' => 'CT-3',
                'activity_status' => ActivityStatusEnum::InProgress->trans(),
            ]),
            $this->buildRow([
                'project_name' => 'کد ۹ رقمی تکراری',
                'internal_code' => '123456789',
                'contract_number' => 'CT-4',
                'activity_status' => ActivityStatusEnum::InProgress->trans(),
            ]),
            $this->buildRow([
                'project_name' => 'کد ۶ رقمی نامعتبر',
                'internal_code' => '123456',
                'contract_number' => 'CT-5',
                'activity_status' => ActivityStatusEnum::InProgress->trans(),
            ]),
            $this->buildRow([
                'project_name' => 'کد ۱۰ رقمی نامعتبر',
                'internal_code' => '1234567890',
                'contract_number' => 'CT-6',
                'activity_status' => ActivityStatusEnum::InProgress->trans(),
            ]),
        ];

        $file = $this->makeExcelFile($headings, $rows);

        $response = $this->postJson('/api/projects/import', ['file' => $file]);

        $response->assertStatus(422)->assertJsonValidationErrors('rows');

        $joined = implode("\n", $response->json('errors.rows'));
        $this->assertStringContainsString('کد ۷ رقمی تکراری', $joined);
        $this->assertStringContainsString('کد ۹ رقمی تکراری', $joined);
        $this->assertStringContainsString('کد ۶ رقمی نامعتبر', $joined);
        $this->assertStringContainsString('کد ۱۰ رقمی نامعتبر', $joined);
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_enum_translations_have_no_zwnj_and_normalize_excel_inputs(): void
    {
        $this->assertSame('راه و راه آهن', ProjectGroupEnum::RoadRailway->trans());
        $this->assertSame('نقشه برداری', StatementItemTypeEnum::Surveying->trans());
        $this->assertSame(ProjectGroupEnum::RoadRailway, ProjectGroupEnum::fromTrans('راه و راه آهن'));
        $this->assertSame(ProjectGroupEnum::RoadRailway, ProjectGroupEnum::fromTrans("راه و راه\u{200C}آهن"));
        $this->assertSame(ProjectGroupEnum::RoadRailway, ProjectGroupEnum::fromTrans('راه و راهآهن'));
        $this->assertSame(StatementItemTypeEnum::Surveying, StatementItemTypeEnum::fromTrans("نقشه\u{200C}برداري"));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return list<mixed>
     */
    private function buildRow(array $overrides): array
    {
        $headingMap = app(ProjectExportService::class)->headingMap();
        $row = [];

        foreach (array_keys($headingMap) as $column) {
            $row[] = $overrides[$column] ?? '';
        }

        return $row;
    }

    /**
     * @param  list<string>  $headings
     * @param  list<list<mixed>>  $rows
     */
    private function makeExcelFile(array $headings, array $rows): UploadedFile
    {
        $data = [$headings, ...$rows];

        $binary = Excel::raw(new class($data) implements FromArray
        {
            /** @param list<list<mixed>> $data */
            public function __construct(private readonly array $data) {}

            public function array(): array
            {
                return $this->data;
            }
        }, ExcelWriter::XLSX);

        return UploadedFile::fake()->createWithContent('projects.xlsx', $binary);
    }
}
