<?php

namespace Tests\Feature\Security;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Earning;
use App\Models\SettlementMonth;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_permission_is_denied_without_a_role(): void
    {
        $user = User::factory()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertFalse(Gate::forUser($user)->allows($permission->value), $permission->value);
        }
    }

    public function test_deactivated_user_loses_all_permissions(): void
    {
        $user = User::factory()->role(Role::Owner)->inactive()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertFalse(Gate::forUser($user)->allows($permission->value), $permission->value);
        }
    }

    public function test_gates_follow_the_role_matrix(): void
    {
        foreach (Role::cases() as $role) {
            $user = User::factory()->role($role)->create();

            foreach (Permission::cases() as $permission) {
                $this->assertSame(
                    $role->allows($permission),
                    Gate::forUser($user)->allows($permission->value),
                    "{$role->value} / {$permission->value}",
                );
            }
        }
    }

    public function test_earnings_cannot_be_added_to_a_closed_month(): void
    {
        $billing = User::factory()->role(Role::Billing)->create();

        $this->assertTrue(Gate::forUser($billing)->allows('create', [Earning::class, '2026-11']));

        $month = new SettlementMonth(['period' => '2026-11']);
        $month->forceFill(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $billing->id])->save();

        $this->assertFalse(Gate::forUser($billing)->allows('create', [Earning::class, '2026-11']));
    }

    public function test_role_assignment_rules(): void
    {
        $owner = User::factory()->role(Role::Owner)->create();
        $techadmin = User::factory()->role(Role::TechAdmin)->create();
        $target = User::factory()->role(Role::FleetManager)->create();

        // Administrator techniczny nie nada roli z dostępem do pieniędzy ani roli właściciela.
        $this->assertTrue(Gate::forUser($techadmin)->allows('assignRole', [$target, Role::FleetManager]));
        $this->assertFalse(Gate::forUser($techadmin)->allows('assignRole', [$target, Role::Billing]));
        $this->assertFalse(Gate::forUser($techadmin)->allows('assignRole', [$target, Role::Owner]));

        // Nikt nie zmienia roli samemu sobie.
        $this->assertFalse(Gate::forUser($owner)->allows('assignRole', [$owner, Role::Billing]));
        $this->assertTrue(Gate::forUser($owner)->allows('assignRole', [$target, Role::Billing]));
    }
}
