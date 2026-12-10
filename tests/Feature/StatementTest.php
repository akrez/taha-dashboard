<?php

namespace Tests\Feature;

use App\Enums\PermissionEnum;
use App\Enums\StatementItemTypeEnum;
use App\Models\Project;
use App\Models\User;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StatementTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $permission = RbacService::new()->findOrCreatePermission(PermissionEnum::Statement->name);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo($permission);

        Sanctum::actingAs($this->user, [], 'api');

        $this->project = Project::factory()->create();
    }

    public function test_statement_can_be_created_for_a_project()
    {
        $response = $this->postJson("/api/projects/{$this->project->id}/statements", [
            'statement_number' => '3',
            'statement_date' => '1404-01-01',
        ]);

        $response->assertCreated();
        $response->assertJsonPath('data.statement_number', '3');
        $response->assertJsonPath('data.statement_date', '1404-01-01');

        $this->assertDatabaseHas('statements', [
            'project_id' => $this->project->id,
            'statement_number' => '3',
            'statement_date' => '1404-01-01',
        ]);
    }

    public function test_statement_number_and_date_are_required()
    {
        $this->postJson("/api/projects/{$this->project->id}/statements", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['statement_number', 'statement_date']);
    }

    public function test_statement_date_must_be_a_valid_jalali_date()
    {
        $this->postJson("/api/projects/{$this->project->id}/statements", [
            'statement_number' => '1',
            'statement_date' => '1404-13-40',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('statement_date');
    }

    public function test_statement_accepts_multiple_items_of_the_same_type()
    {
        $statement = $this->project->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1404-01-01',
        ]);

        foreach (range(1, 2) as $ignored) {
            $this->postJson("/api/statements/{$statement->id}/items", [
                'type' => StatementItemTypeEnum::Studies->name,
                'submitted_price' => 1000,
                'approved_price' => 900,
            ])->assertCreated();
        }

        $this->assertDatabaseCount('statement_items', 2);
    }

    public function test_statement_item_prices_are_required()
    {
        $statement = $this->project->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1404-01-01',
        ]);

        $this->postJson("/api/statements/{$statement->id}/items", [
            'type' => StatementItemTypeEnum::Studies->name,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['submitted_price', 'approved_price']);
    }

    public function test_statement_item_type_must_be_known()
    {
        $statement = $this->project->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1404-01-01',
        ]);

        $this->postJson("/api/statements/{$statement->id}/items", [
            'type' => 'Unknown',
            'submitted_price' => 100,
            'approved_price' => 100,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('type');
    }

    public function test_statement_item_can_be_updated_and_deleted()
    {
        $statement = $this->project->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1404-01-01',
        ]);

        $item = $statement->items()->create([
            'type' => StatementItemTypeEnum::Vehicle,
            'submitted_price' => 100,
            'approved_price' => 80,
        ]);

        $this->putJson("/api/statement-items/{$item->id}", [
            'type' => StatementItemTypeEnum::Surveying->name,
            'submitted_price' => 5000,
            'approved_price' => 4500,
        ])->assertOk()
            ->assertJsonPath('data.type', StatementItemTypeEnum::Surveying->name)
            ->assertJsonPath('data.submitted_price', 5000);

        $this->deleteJson("/api/statement-items/{$item->id}")->assertOk();

        $this->assertDatabaseMissing('statement_items', ['id' => $item->id]);
    }

    public function test_statement_can_be_updated_but_not_deleted()
    {
        $statement = $this->project->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1404-01-01',
        ]);

        $this->putJson("/api/statements/{$statement->id}", [
            'statement_number' => '2',
            'statement_date' => '1404-02-02',
        ])->assertOk()
            ->assertJsonPath('data.statement_number', '2')
            ->assertJsonPath('data.statement_date', '1404-02-02');

        // صورت وضعیت حذف نمی‌شود؛ مسیری برای حذف وجود ندارد.
        $this->deleteJson("/api/statements/{$statement->id}")->assertStatus(405);

        $this->assertDatabaseHas('statements', ['id' => $statement->id]);
    }

    public function test_statements_are_listed_with_project_meta_and_totals()
    {
        $statement = $this->project->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1404-01-01',
        ]);

        $statement->items()->create([
            'type' => StatementItemTypeEnum::Studies,
            'submitted_price' => 1000,
            'approved_price' => 800,
        ]);
        $statement->items()->create([
            'type' => StatementItemTypeEnum::Laboratory,
            'submitted_price' => 2000,
            'approved_price' => 1500,
        ]);

        $response = $this->getJson("/api/projects/{$this->project->id}/statements");

        $response->assertOk();
        $response->assertJsonPath('project.id', $this->project->id);
        $response->assertJsonCount(2, 'data.0.items');
        $response->assertJsonPath('data.0.items_count', 2);
        $response->assertJsonPath('data.0.submitted_total', 3000);
        $response->assertJsonPath('data.0.approved_total', 2300);
    }

    public function test_statements_index_can_be_searched_by_number_or_date()
    {
        $this->project->statements()->create([
            'statement_number' => '12',
            'statement_date' => '1404-01-15',
        ]);
        $this->project->statements()->create([
            'statement_number' => '34',
            'statement_date' => '1404-05-20',
        ]);

        $this->getJson("/api/projects/{$this->project->id}/statements?search=۱۲")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.statement_number', '12');

        $this->getJson("/api/projects/{$this->project->id}/statements?search=1404-05")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.statement_number', '34');
    }

    public function test_single_statement_can_be_viewed_with_items_and_project_meta()
    {
        $statement = $this->project->statements()->create([
            'statement_number' => '5',
            'statement_date' => '1404-03-10',
        ]);

        $statement->items()->create([
            'type' => StatementItemTypeEnum::Studies,
            'submitted_price' => 4000,
            'approved_price' => 3500,
        ]);

        $this->getJson("/api/statements/{$statement->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $statement->id)
            ->assertJsonPath('data.statement_number', '5')
            ->assertJsonPath('data.items_count', 1)
            ->assertJsonPath('data.submitted_total', 4000)
            ->assertJsonPath('data.approved_total', 3500)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('project.id', $this->project->id)
            ->assertJsonStructure(['item_types']);
    }

    public function test_statements_require_the_statement_permission()
    {
        $statement = $this->project->statements()->create([
            'statement_number' => '1',
            'statement_date' => '1404-01-01',
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user, [], 'api');

        $this->getJson("/api/projects/{$this->project->id}/statements")->assertStatus(403);
        $this->getJson("/api/statements/{$statement->id}")->assertStatus(403);
    }
}
