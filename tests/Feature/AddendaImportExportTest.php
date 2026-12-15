<?php

namespace Tests\Feature;

use App\Enums\CurrencyUnitEnum;
use App\Enums\PermissionEnum;
use App\Models\Project;
use App\Models\User;
use App\Services\AddendaExportService;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class AddendaImportExportTest extends TestCase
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

        $this->get('/api/addenda/export')->assertStatus(403);
        $this->postJson('/api/addenda/import', [])->assertStatus(403);
    }

    public function test_export_outputs_addenda_of_all_projects_with_project_code_and_persian_currency(): void
    {
        $first = Project::factory()->create(['internal_code' => '00123456']);
        $second = Project::factory()->create(['internal_code' => '00987654']);

        $first->addenda()->create([
            'number' => 2,
            'duration' => 6,
            'amount_rials' => 1500000,
            'amount_currency' => 2000,
            'currency_unit' => CurrencyUnitEnum::USD,
        ]);
        $first->addenda()->create(['number' => 1, 'duration' => 3]);
        $second->addenda()->create([
            'number' => 1,
            'duration' => 4,
            'currency_unit' => CurrencyUnitEnum::EUR,
        ]);

        $response = $this->get('/api/addenda/export');
        $response->assertOk();

        $sheets = Excel::toArray(
            new class {},
            $response->baseResponse->getFile()->getPathname(),
            null,
            ExcelWriter::XLSX,
        );

        $rows = $sheets[0];
        $expectedHeadings = app(AddendaExportService::class)->headings();

        $this->assertSame($expectedHeadings, $rows[0]);
        $this->assertCount(6, $rows[0]);
        $this->assertCount(4, $rows);

        $firstProjectRows = array_values(array_filter(
            array_slice($rows, 1),
            fn (array $row) => (string) $row[0] === '00123456',
        ));

        $this->assertCount(2, $firstProjectRows);
        $this->assertSame(1, (int) $firstProjectRows[0][1]);
        $this->assertSame(2, (int) $firstProjectRows[1][1]);
        $this->assertSame(CurrencyUnitEnum::USD->trans(), $firstProjectRows[1][5]);

        $secondProjectRows = array_values(array_filter(
            array_slice($rows, 1),
            fn (array $row) => (string) $row[0] === '00987654',
        ));

        $this->assertCount(1, $secondProjectRows);
        $this->assertSame(CurrencyUnitEnum::EUR->trans(), $secondProjectRows[0][5]);
    }

    public function test_import_rejects_missing_headings(): void
    {
        $file = $this->makeExcelFile(['کد داخلی سپهر', 'شماره الحاقیه'], [
            ['00123456', 1],
        ]);

        $this->postJson('/api/addenda/import', ['file' => $file])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rows');

        $this->assertDatabaseCount('addenda', 0);
    }

    public function test_import_validates_all_rows_before_writing_and_reports_row_and_project(): void
    {
        $project = Project::factory()->create(['internal_code' => '00112233']);

        $unknownProjectRow = $this->buildRow([
            'internal_code' => '99999999',
            'number' => 1,
        ]);

        $invalidNumberRow = $this->buildRow([
            'internal_code' => '00112233',
            'number' => 0,
        ]);

        $duplicateRow = $this->buildRow([
            'internal_code' => '00112233',
            'number' => 1,
        ]);

        $duplicateAgainRow = $this->buildRow([
            'internal_code' => '00112233',
            'number' => 1,
        ]);

        $badCurrencyRow = $this->buildRow([
            'internal_code' => '00112233',
            'number' => 2,
            'currency_unit' => 'دلار آمریکا',
        ]);

        $file = $this->makeExcelFile(
            app(AddendaExportService::class)->headings(),
            [$unknownProjectRow, $invalidNumberRow, $duplicateRow, $duplicateAgainRow, $badCurrencyRow],
        );

        $response = $this->postJson('/api/addenda/import', ['file' => $file]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('rows');

        $joined = implode("\n", $response->json('errors.rows'));

        $this->assertStringContainsString('ردیف 2', $joined);
        $this->assertStringContainsString('99999999', $joined);
        $this->assertStringContainsString('ردیف 3', $joined);
        $this->assertStringContainsString('ردیف 5', $joined);
        $this->assertStringContainsString('دلار آمریکا', $joined);

        $this->assertDatabaseCount('addenda', 0);
        $this->assertSame(0, $project->addenda()->count());
    }

    public function test_import_replaces_all_addenda_of_projects_in_file_after_validating(): void
    {
        $project = Project::factory()->create([
            'internal_code' => '00112233',
            'contract_end_date' => '1403-01-01',
        ]);
        $other = Project::factory()->create(['internal_code' => '00987654']);

        $project->addenda()->create(['number' => 1, 'duration' => 3]);
        $project->addenda()->create(['number' => 2, 'duration' => 4]);
        $otherAddendum = $other->addenda()->create(['number' => 1, 'duration' => 5]);

        $file = $this->makeExcelFile(app(AddendaExportService::class)->headings(), [
            $this->buildRow([
                'internal_code' => '00112233',
                'number' => '۱',
                'duration' => '9',
                'amount_rials' => '1,500,000',
                'amount_currency' => '2000',
                'currency_unit' => CurrencyUnitEnum::USD->trans(),
            ]),
            $this->buildRow([
                'internal_code' => '00112233',
                'number' => 3,
                'duration' => 7,
            ]),
        ]);

        $response = $this->postJson('/api/addenda/import', ['file' => $file]);

        $response->assertOk()
            ->assertJsonPath('data.total_rows', 2)
            ->assertJsonPath('data.created_addenda', 2)
            ->assertJsonPath('data.deleted_addenda', 2);

        $this->assertSame([1, 3], $project->addenda()->orderBy('number')->pluck('number')->all());

        $first = $project->addenda()->where('number', 1)->firstOrFail();
        $this->assertSame(9, $first->duration);
        $this->assertSame(1500000, $first->amount_rials);
        $this->assertSame(2000, $first->amount_currency);
        $this->assertSame(CurrencyUnitEnum::USD, $first->currency_unit);

        $this->assertSame(7, $project->addenda()->where('number', 3)->value('duration'));

        $this->assertDatabaseHas('addenda', [
            'id' => $otherAddendum->id,
            'project_id' => $other->id,
            'number' => 1,
            'duration' => 5,
        ]);

        $this->assertSame('1404-05-01', $project->refresh()->contract_end_date_with_addendum);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return list<mixed>
     */
    private function buildRow(array $overrides): array
    {
        $headingMap = app(AddendaExportService::class)->headingMap();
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

        return UploadedFile::fake()->createWithContent('addenda.xlsx', $binary);
    }
}
