<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The offline outbox resends a create under the key it was first sent with;
 * the server must answer a repeat with the original record, never a second one.
 */
class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_resent_create_returns_the_first_record(): void
    {
        $this->actingAs($this->userWith(['expenses.create']));
        $headers = ['Idempotency-Key' => 'offline-0001-abcd'];

        $first = $this->postJson('/api/expenses', $this->expense(), $headers)->assertCreated();
        $again = $this->postJson('/api/expenses', $this->expense(), $headers)->assertCreated();

        $again->assertHeader('Idempotent-Replayed', 'true');
        $this->assertSame($first->json('data.id'), $again->json('data.id'));
        $this->assertSame(1, Expense::query()->count());
    }

    public function test_different_keys_and_no_key_create_separate_records(): void
    {
        $this->actingAs($this->userWith(['expenses.create']));

        $this->postJson('/api/expenses', $this->expense(), ['Idempotency-Key' => 'offline-0001-abcd'])->assertCreated();
        $this->postJson('/api/expenses', $this->expense(), ['Idempotency-Key' => 'offline-0002-abcd'])->assertCreated();
        $this->postJson('/api/expenses', $this->expense())->assertCreated();
        $this->postJson('/api/expenses', $this->expense())->assertCreated();

        $this->assertSame(4, Expense::query()->count());
    }

    public function test_a_rejected_create_is_not_remembered(): void
    {
        $this->actingAs($this->userWith(['expenses.create']));
        $headers = ['Idempotency-Key' => 'offline-0003-abcd'];

        $this->postJson('/api/expenses', ['amount' => '10'] + $this->expense(['expense_category_id' => null]), $headers)
            ->assertUnprocessable();

        $this->postJson('/api/expenses', $this->expense(), $headers)->assertCreated();
        $this->assertSame(1, Expense::query()->count());
    }

    public function test_keys_are_per_user(): void
    {
        $headers = ['Idempotency-Key' => 'offline-0004-abcd'];

        $this->actingAs($this->userWith(['expenses.create']));
        $this->postJson('/api/expenses', $this->expense(), $headers)->assertCreated();

        $this->actingAs($this->userWith(['expenses.create']));
        $this->postJson('/api/expenses', $this->expense(), $headers)
            ->assertCreated()
            ->assertHeaderMissing('Idempotent-Replayed');

        $this->assertSame(2, Expense::query()->count());
    }

    public function test_a_malformed_key_is_refused(): void
    {
        $this->actingAs($this->userWith(['expenses.create']));

        $this->postJson('/api/expenses', $this->expense(), ['Idempotency-Key' => 'bad key!'])->assertStatus(400);
        $this->assertSame(0, Expense::query()->count());
    }

    private function expense(array $overrides = []): array
    {
        return $overrides + [
            'expense_category_id' => ExpenseCategory::query()->value('id'),
            'amount' => '25',
            'payment_method' => 'CASH',
            'expense_date' => now()->toDateString(),
        ];
    }

    private function userWith(array $permissions): User
    {
        $user = User::factory()->create();
        $role = Role::query()->create(['name' => 'دور '.$user->id, 'slug' => 'role-'.$user->id]);

        foreach ($permissions as $slug) {
            $role->permissions()->attach(
                Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug, 'group' => explode('.', $slug)[0]])
            );
        }

        $user->roles()->attach($role);

        return $user;
    }
}
