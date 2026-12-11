<?php

namespace Tests\Feature;

use App\Enums\PermissionEnum;
use App\Models\Employer;
use App\Models\User;
use App\Services\RbacService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmployerUniquenessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $permission = RbacService::new()->findOrCreatePermission(PermissionEnum::Employer->name);

        $user = User::factory()->create();
        $user->givePermissionTo($permission);

        Sanctum::actingAs($user, [], 'api');
    }

    public function test_employer_name_must_be_unique_when_creating(): void
    {
        Employer::factory()->create(['name' => 'شرکت مترو']);

        $this->postJson('/api/employers', [
            'name' => 'شرکت مترو',
            'is_active' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_employer_name_must_be_unique_when_updating_another_record_but_allows_self(): void
    {
        $first = Employer::factory()->create(['name' => 'کارفرمای اول']);
        $second = Employer::factory()->create(['name' => 'کارفرمای دوم']);

        $this->putJson("/api/employers/{$second->id}", [
            'name' => 'کارفرمای اول',
            'is_active' => true,
        ])->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->putJson("/api/employers/{$second->id}", [
            'name' => 'کارفرمای دوم',
            'representative_name' => 'نماینده جدید',
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.representative_name', 'نماینده جدید');
    }

    public function test_employer_name_is_unique_at_database_level(): void
    {
        Employer::query()->create(['name' => 'کارفرمای یکتا']);

        $this->expectException(QueryException::class);

        Employer::query()->create(['name' => 'کارفرمای یکتا']);
    }
}
