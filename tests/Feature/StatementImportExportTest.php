<?php

namespace Tests\Feature;

use App\Enums\PermissionEnum;
use App\Enums\StatementItemTypeEnum;
use App\Models\Project;
use App\Models\User;
use App\Services\RbacService;
use App\Services\StatementExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class StatementImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('fa');

        $permission = RbacService::new()->findOrCreatePermission(PermissionEnum::Statement->name);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo($permission);

        Sanctum::actingAs($this->user, [], 'api');
    }

    public function test_export_and_import_require_statement_permission(): void
    {
        $unauthorized = User::factory()->create();
        Sanctum::actingAs($unauthorized, [], 'api');

        $this->get('/api/statements/export')->assertStatus(403);
        $this->postJson('/api/statements/import', [])->assertStatus(403);
    }

    public function test_export_outputs_statements_of_all_projects_with_items_and_persian_type(): void
    {
        $first = Project::factory()->create(['internal_code' => '00123456']);
        $second = Project::factory()->create(['internal_code' => '00987654']);

        $statement = $first->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1403-05-01',
        ]);
        $statement->items()->create([
            'type' => StatementItemTypeEnum::Studies,
            'submitted_price' => 1500000,
            'approved_price' => 1200000,
        ]);
        $statement->items()->create([
            'type' => StatementItemTypeEnum::Laboratory,
            'submitted_price' => 200000,
            'approved_price' => 180000,
        ]);

        $first->statements()->create([
            'statement_number' => '2',
            'statement_date' => '1403-06-01',
        ]);

        $second->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1403-05-02',
        ]);

        $response = $this->get('/api/statements/export');
        $response->assertOk();

        $sheets = Excel::toArray(
            new class {},
            $response->baseResponse->getFile()->getPathname(),
            null,
            ExcelWriter::XLSX,
        );

        $rows = $sheets[0];
        $expectedHeadings = app(StatementExportService::class)->headings();

        $this->assertSame($expectedHeadings, $rows[0]);
        $this->assertCount(6, $rows[0]);
        $this->assertCount(5, $rows);

        $this->assertSame('00123456', (string) $rows[1][0]);
        $this->assertSame('1', (string) $rows[1][1]);
        $this->assertSame('1403-05-01', (string) $rows[1][2]);
        $this->assertSame(StatementItemTypeEnum::Studies->trans(), $rows[1][3]);
        $this->assertSame(1500000, (int) $rows[1][4]);
        $this->assertSame(1200000, (int) $rows[1][5]);

        $this->assertSame(StatementItemTypeEnum::Laboratory->trans(), $rows[2][3]);

        // Statement without items is exported as a single row with empty item columns.
        $this->assertSame('2', (string) $rows[3][1]);
        $this->assertSame('', (string) ($rows[3][3] ?? ''));

        $this->assertSame('00987654', (string) $rows[4][0]);
    }

    public function test_import_rejects_missing_headings(): void
    {
        $file = $this->makeExcelFile(['کد داخلی سپهر', 'شماره صورت وضعیت'], [
            ['00123456', '1'],
        ]);

        $this->postJson('/api/statements/import', ['file' => $file])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rows');

        $this->assertDatabaseCount('statements', 0);
        $this->assertDatabaseCount('statement_items', 0);
    }

    public function test_import_validates_all_rows_before_writing(): void
    {
        $project = Project::factory()->create(['internal_code' => '00112233']);

        $unknownProjectRow = $this->buildRow([
            'internal_code' => '99999999',
            'statement_number' => '1',
            'statement_date' => '1403-05-01',
        ]);

        $invalidDateRow = $this->buildRow([
            'internal_code' => '00112233',
            'statement_number' => '2',
            'statement_date' => '1403-13-01',
        ]);

        $badTypeRow = $this->buildRow([
            'internal_code' => '00112233',
            'statement_number' => '3',
            'statement_date' => '1403-05-01',
            'type' => 'نوع نامعتبر',
            'submitted_price' => '1000',
            'approved_price' => '1000',
        ]);

        $missingPriceRow = $this->buildRow([
            'internal_code' => '00112233',
            'statement_number' => '4',
            'statement_date' => '1403-05-01',
            'type' => StatementItemTypeEnum::Studies->trans(),
            'submitted_price' => '1000',
        ]);

        $file = $this->makeExcelFile(
            app(StatementExportService::class)->headings(),
            [$unknownProjectRow, $invalidDateRow, $badTypeRow, $missingPriceRow],
        );

        $response = $this->postJson('/api/statements/import', ['file' => $file]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('rows');

        $joined = implode("\n", $response->json('errors.rows'));

        $this->assertStringContainsString('ردیف 2', $joined);
        $this->assertStringContainsString('99999999', $joined);
        $this->assertStringContainsString('ردیف 3', $joined);
        $this->assertStringContainsString('نوع نامعتبر', $joined);
        $this->assertStringContainsString('قیمت تاییدی', $joined);

        $this->assertDatabaseCount('statements', 0);
        $this->assertDatabaseCount('statement_items', 0);
        $this->assertSame(0, $project->statements()->count());
    }

    public function test_import_replaces_all_statements_of_projects_in_file_after_validating(): void
    {
        $project = Project::factory()->create(['internal_code' => '00112233']);
        $other = Project::factory()->create(['internal_code' => '00987654']);

        $oldStatement = $project->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1403-01-01',
        ]);
        $oldStatement->items()->create([
            'type' => StatementItemTypeEnum::Studies,
            'submitted_price' => 100,
            'approved_price' => 100,
        ]);

        $otherStatement = $other->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1403-01-02',
        ]);
        $otherStatement->items()->create([
            'type' => StatementItemTypeEnum::Vehicle,
            'submitted_price' => 500,
            'approved_price' => 500,
        ]);

        $file = $this->makeExcelFile(app(StatementExportService::class)->headings(), [
            $this->buildRow([
                'internal_code' => '00112233',
                'statement_number' => '۱',
                'statement_date' => '۱۴۰۳-۰۵-۰۱',
                'type' => StatementItemTypeEnum::Studies->trans(),
                'submitted_price' => '1,500,000',
                'approved_price' => '1,200,000',
            ]),
            $this->buildRow([
                'internal_code' => '00112233',
                'statement_number' => '1',
                'statement_date' => '1403-05-01',
                'type' => StatementItemTypeEnum::Laboratory->trans(),
                'submitted_price' => '200000',
                'approved_price' => '180000',
            ]),
            $this->buildRow([
                'internal_code' => '00112233',
                'statement_number' => '2',
                'statement_date' => '1403-06-01',
            ]),
        ]);

        $response = $this->postJson('/api/statements/import', ['file' => $file]);

        $response->assertOk()
            ->assertJsonPath('data.total_rows', 3)
            ->assertJsonPath('data.created_statements', 2)
            ->assertJsonPath('data.created_items', 2)
            ->assertJsonPath('data.deleted_statements', 1);

        $statements = $project->statements()->with('items')->orderBy('statement_number')->get();

        $this->assertCount(2, $statements);
        $this->assertSame('1', $statements[0]->statement_number);
        $this->assertSame('1403-05-01', $statements[0]->statement_date);
        $this->assertCount(2, $statements[0]->items);
        $this->assertSame(
            [StatementItemTypeEnum::Studies->name, StatementItemTypeEnum::Laboratory->name],
            $statements[0]->items->pluck('type')->map(fn ($type) => $type->name)->all(),
        );
        $this->assertSame(1500000, $statements[0]->items[0]->submitted_price);
        $this->assertSame(1200000, $statements[0]->items[0]->approved_price);

        $this->assertSame('2', $statements[1]->statement_number);
        $this->assertCount(0, $statements[1]->items);

        $this->assertDatabaseHas('statements', [
            'id' => $otherStatement->id,
            'project_id' => $other->id,
            'statement_number' => '1',
        ]);
        $this->assertDatabaseHas('statement_items', [
            'statement_id' => $otherStatement->id,
            'type' => StatementItemTypeEnum::Vehicle->name,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return list<mixed>
     */
    private function buildRow(array $overrides): array
    {
        $headingMap = app(StatementExportService::class)->headingMap();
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

        return UploadedFile::fake()->createWithContent('statements.xlsx', $binary);
    }
}
