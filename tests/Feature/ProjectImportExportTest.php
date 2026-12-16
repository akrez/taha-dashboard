<?php

namespace Tests\Feature;

use App\Enums\ActivityStatusEnum;
use App\Enums\CivilStatusEnum;
use App\Enums\ContractTypeEnum;
use App\Enums\CountryEnum;
use App\Enums\CurrencyUnitEnum;
use App\Enums\PermissionEnum;
use App\Enums\ProjectGroupEnum;
use App\Enums\ProjectTypeEnum;
use App\Enums\ProvinceEnum;
use App\Models\Employer;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectExportService;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ProjectImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('fa');

        $permission = RbacService::new()->findOrCreatePermission(PermissionEnum::Project->name);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo($permission);

        Sanctum::actingAs($this->user, [], 'api');
    }

    public function test_export_and_import_require_project_permission(): void
    {
        $unauthorized = User::factory()->create();
        Sanctum::actingAs($unauthorized, [], 'api');

        $this->get('/api/projects/export')->assertStatus(403);
        $this->postJson('/api/projects/import', [])->assertStatus(403);
    }

    public function test_export_outputs_persian_translations_boolean_status_and_only_visible_fields(): void
    {
        $employer = Employer::factory()->create(['name' => 'شهرداری تهران']);

        Project::factory()->create([
            'project_name' => 'خط ۷ مترو',
            'internal_code' => '00123456',
            'contract_number' => 'CT-1403/1',
            'plan_code' => 'HIDDEN-PLAN',
            'project_dimension' => 12.50,
            'unit' => 'کیلومتر',
            'country' => CountryEnum::IRN,
            'province' => ProvinceEnum::THR,
            'county' => 'تهران',
            'employer_id' => $employer->id,
            'workshop_address' => 'تهران، میدان آزادی',
            'initial_amount_rials' => 500000000,
            'initial_amount_currency' => 10000,
            'currency_unit' => CurrencyUnitEnum::USD,
            'initial_contract_duration' => 24,
            'contract_date' => '1403-01-15',
            'notification_date' => '1403-01-20',
            'project_start_date' => '1403-02-01',
            'contract_end_date' => '1405-02-01',
            'activity_status' => ActivityStatusEnum::InProgress,
            'is_civil' => CivilStatusEnum::Civil,
            'contract_type' => ContractTypeEnum::DI,
            'project_type' => [ProjectTypeEnum::SiteSupervision->name],
            'project_group' => ProjectGroupEnum::Metro,
            'is_active' => true,
        ]);

        Project::factory()->create([
            'project_name' => 'پروژه غیرفعال',
            'internal_code' => '87654321',
            'contract_number' => 'CT-1403/2',
            'activity_status' => ActivityStatusEnum::FinalDelivery,
            'is_active' => false,
        ]);

        $response = $this->get('/api/projects/export');
        $response->assertOk();

        $sheets = Excel::toArray(
            new class {},
            $response->baseResponse->getFile()->getPathname(),
            null,
            ExcelWriter::XLSX,
        );

        $rows = $sheets[0];
        $expectedHeadings = app(ProjectExportService::class)->headings();

        $this->assertSame($expectedHeadings, $rows[0]);
        $this->assertCount(25, $rows[0]);
        $this->assertNotContains('کد طرح', $rows[0]);
        $this->assertNotContains('تاریخ خاتمه با الحاقیه', $rows[0]);

        $firstRow = array_combine($rows[0], $rows[1]);
        $this->assertSame('خط ۷ مترو', $firstRow['پروژه']);
        $this->assertSame('00123456', (string) $firstRow['کد داخلی سپهر']);
        $this->assertSame(ProvinceEnum::THR->trans(), $firstRow['استان']);
        $this->assertSame('شهرداری تهران', $firstRow['کارفرما']);
        $this->assertSame(CurrencyUnitEnum::USD->trans(), $firstRow['واحد ارزی']);
        $this->assertSame(ActivityStatusEnum::InProgress->trans(), $firstRow['وضعیت فعالیت قرارداد']);
        $this->assertSame(CivilStatusEnum::Civil->trans(), $firstRow['وضعیت عمرانی پروژه']);
        $this->assertSame(ContractTypeEnum::DI->trans(), $firstRow['نوع قرارداد']);
        $this->assertSame(ProjectTypeEnum::SiteSupervision->trans(), $firstRow['نوع پروژه']);
        $this->assertSame(ProjectGroupEnum::Metro->trans(), $firstRow['گروه پروژه']);
        $this->assertSame('فعال', $firstRow['وضعیت پروژه در سیستم']);

        $secondRow = array_combine($rows[0], $rows[2]);
        $this->assertSame(ActivityStatusEnum::FinalDelivery->trans(), $secondRow['وضعیت فعالیت قرارداد']);
        $this->assertEmpty($secondRow['وضعیت پروژه در سیستم']);
    }

    public function test_import_rejects_missing_headings(): void
    {
        $file = $this->makeExcelFile(['پروژه', 'کد داخلی سپهر'], [
            ['پروژه تست', '12345678'],
        ]);

        $this->postJson('/api/projects/import', ['file' => $file])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rows');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_import_validates_all_rows_before_writing_and_reports_row_and_project(): void
    {
        $headings = app(ProjectExportService::class)->headings();

        $validRow = $this->buildRow([
            'project_name' => 'پروژه سالم',
            'internal_code' => '11112222',
            'contract_number' => 'CT-100',
            'employer_id' => 'کارفرمای جدید تست',
            'activity_status' => ActivityStatusEnum::InProgress->trans(),
        ]);

        $shortCodeRow = $this->buildRow([
            'project_name' => 'پروژه کد کوتاه',
            'internal_code' => '1234',
            'contract_number' => 'CT-101',
            'activity_status' => ActivityStatusEnum::InProgress->trans(),
        ]);

        $badEnumAndDateRow = $this->buildRow([
            'project_name' => 'پروژه خطای متعدد',
            'internal_code' => '33334444',
            'contract_number' => 'CT-102',
            'project_start_date' => '1403-05-10',
            'contract_end_date' => '1403-05-01',
            'contract_type' => 'نوع نامعتبر',
            'activity_status' => ActivityStatusEnum::InProgress->trans(),
        ]);

        $duplicateCodeRow = $this->buildRow([
            'project_name' => 'پروژه تکراری',
            'internal_code' => '11112222',
            'contract_number' => 'CT-103',
            'activity_status' => ActivityStatusEnum::InProgress->trans(),
        ]);

        $file = $this->makeExcelFile($headings, [$validRow, $shortCodeRow, $badEnumAndDateRow, $duplicateCodeRow]);

        $response = $this->postJson('/api/projects/import', ['file' => $file]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('rows');

        $errors = $response->json('errors.rows');
        $joined = implode("\n", $errors);

        $this->assertStringContainsString('ردیف 3', $joined);
        $this->assertStringContainsString('پروژه کد کوتاه', $joined);
        $this->assertStringContainsString('ردیف 4', $joined);
        $this->assertStringContainsString('پروژه خطای متعدد', $joined);
        $this->assertStringContainsString('ردیف 5', $joined);
        $this->assertStringContainsString('پروژه تکراری', $joined);

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('employers', 0);
    }

    public function test_import_creates_updates_clears_empty_fields_handles_employers_and_reports_stats(): void
    {
        $inactiveEmployer = Employer::factory()->create([
            'name' => 'کارفرمای غیرفعال',
            'is_active' => false,
        ]);

        $existing = Project::factory()->create([
            'project_name' => 'نام قبلی',
            'internal_code' => '00112233',
            'contract_number' => 'OLD-1',
            'unit' => 'متر',
            'province' => ProvinceEnum::THR,
            'employer_id' => $inactiveEmployer->id,
            'activity_status' => ActivityStatusEnum::InProgress,
            'is_active' => true,
        ]);
        $existing->addenda()->create(['number' => 1, 'duration' => 6]);

        $untouched = Project::factory()->create([
            'project_name' => 'پروژه خارج از فایل',
            'internal_code' => '99887766',
            'is_active' => true,
        ]);

        $headings = app(ProjectExportService::class)->headings();

        $updateRow = $this->buildRow([
            'project_name' => 'نام به‌روزشده',
            'internal_code' => '00112233',
            'contract_number' => 'NEW-1',
            'unit' => '',
            'province' => '',
            'employer_id' => 'کارفرمای غیرفعال',
            'project_start_date' => '1403-01-01',
            'contract_end_date' => '1403-06-01',
            'activity_status' => ActivityStatusEnum::TemporaryDelivery->trans(),
            'is_active' => '',
        ]);

        $createRow = $this->buildRow([
            'project_name' => 'پروژه تازه ساخته‌شده',
            'internal_code' => '۱۲۳۴۵۶۷۸',
            'contract_number' => 'CT-202',
            'project_dimension' => '25.5',
            'province' => ProvinceEnum::ESF->trans(),
            'employer_id' => 'کارفرمای خودکار جدید',
            'initial_amount_rials' => '1,500,000',
            'currency_unit' => CurrencyUnitEnum::EUR->trans(),
            'contract_date' => '۱۴۰۳-۰۲-۱۰',
            'activity_status' => ActivityStatusEnum::InProgress->trans(),
            'is_civil' => CivilStatusEnum::CivilAndNonCivil->trans(),
            'contract_type' => ContractTypeEnum::GHD->trans(),
            'project_type' => ProjectTypeEnum::StudiesDesign->trans(),
            'project_group' => ProjectGroupEnum::RoadRailway->trans(),
            'is_active' => 'فعال',
        ]);

        $file = $this->makeExcelFile($headings, [$updateRow, $createRow]);

        $response = $this->postJson('/api/projects/import', ['file' => $file]);

        $response->assertOk()
            ->assertJsonPath('data.total_rows', 2)
            ->assertJsonPath('data.created_projects', 1)
            ->assertJsonPath('data.updated_projects', 1);

        $existing->refresh();
        $this->assertSame('نام به‌روزشده', $existing->project_name);
        $this->assertSame('NEW-1', $existing->contract_number);
        $this->assertNull($existing->unit);
        $this->assertNull($existing->province);
        $this->assertSame($inactiveEmployer->id, $existing->employer_id);
        $this->assertSame(ActivityStatusEnum::TemporaryDelivery, $existing->activity_status);
        $this->assertFalse($existing->is_active);
        $this->assertSame('1403-12-01', $existing->contract_end_date_with_addendum);

        $created = Project::query()->where('internal_code', '12345678')->firstOrFail();
        $this->assertSame('پروژه تازه ساخته‌شده', $created->project_name);
        $this->assertSame('25.50', $created->project_dimension);
        $this->assertSame(ProvinceEnum::ESF, $created->province);
        $this->assertSame(1500000, $created->initial_amount_rials);
        $this->assertSame(CurrencyUnitEnum::EUR, $created->currency_unit);
        $this->assertSame('1403-02-10', $created->contract_date);
        $this->assertSame(ActivityStatusEnum::InProgress, $created->activity_status);
        $this->assertSame(CivilStatusEnum::CivilAndNonCivil, $created->is_civil);
        $this->assertSame(ContractTypeEnum::GHD, $created->contract_type);
        $this->assertSame([ProjectTypeEnum::StudiesDesign->name], $created->project_type);
        $this->assertSame(ProjectGroupEnum::RoadRailway, $created->project_group);
        $this->assertTrue($created->is_active);
        $this->assertDatabaseHas('employers', [
            'name' => 'کارفرمای خودکار جدید',
            'is_active' => true,
        ]);

        $untouched->refresh();
        $this->assertTrue($untouched->is_active);
        $this->assertSame('پروژه خارج از فایل', $untouched->project_name);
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
