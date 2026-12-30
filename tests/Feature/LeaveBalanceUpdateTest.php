<?php

namespace Tests\Feature;

use App\Models\LeaveBalance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LeaveBalanceUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;
    private LeaveBalance $balance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->employee = User::factory()->create([
            'role' => 'Pegawai',
            'is_active' => 1,
        ]);

        $this->balance = LeaveBalance::create([
            'user_id' => $this->employee->id,
            'year' => 2026,
            'initial_quota' => 12,
            'used_quota' => 0,
            'remaining_quota' => 12,
            'remaining_n1' => 4,
            'remaining_n2' => 2,
        ]);
    }

    public function test_operator_can_view_and_update_leave_balance(): void
    {
        $operator = User::factory()->create([
            'role' => 'Operator',
            'is_active' => 1,
        ]);

        $this->actingAs($operator)
            ->get(route('leaves.balances', ['year' => 2026]))
            ->assertOk()
            ->assertSee('Edit Kuota');

        $this->actingAs($operator)
            ->put(route('leaves.update_balance', $this->balance->id), [
                'remaining_n2' => 1,
                'remaining_n1' => 3,
                'initial_quota' => 12,
                'used_quota' => 2,
                'remaining_quota' => 10,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Saldo cuti pegawai berhasil diperbarui.');

        $this->assertDatabaseHas('leave_balances', [
            'id' => $this->balance->id,
            'remaining_n2' => 1,
            'remaining_n1' => 3,
            'initial_quota' => 12,
            'used_quota' => 2,
            'remaining_quota' => 10,
        ]);
    }

    public function test_admin_and_kasubag_can_update_leave_balance(): void
    {
        foreach (['Admin', 'Kasubag'] as $index => $role) {
            $actor = User::factory()->create([
                'role' => $role,
                'is_active' => 1,
            ]);

            $this->actingAs($actor)
                ->put(route('leaves.update_balance', $this->balance->id), [
                    'remaining_n2' => $index,
                    'remaining_n1' => 2,
                    'initial_quota' => 12,
                    'used_quota' => 1,
                    'remaining_quota' => 11,
                ])
                ->assertRedirect()
                ->assertSessionHas('success');

            $this->assertSame($index, $this->balance->fresh()->remaining_n2);
        }
    }

    public function test_pimpinan_can_view_balances_as_read_only_and_cannot_update(): void
    {
        $pimpinan = User::factory()->create([
            'role' => 'Pimpinan',
            'is_active' => 1,
        ]);

        $this->actingAs($pimpinan)
            ->get(route('leaves.balances', ['year' => 2026]))
            ->assertOk()
            ->assertDontSee('Edit Kuota')
            ->assertSee('Lihat Saja');

        $this->actingAs($pimpinan)
            ->put(route('leaves.update_balance', $this->balance->id), [
                'remaining_n2' => 0,
                'remaining_n1' => 0,
                'initial_quota' => 12,
                'used_quota' => 0,
                'remaining_quota' => 12,
            ])
            ->assertForbidden();
    }

    public function test_pegawai_cannot_view_or_update_balances(): void
    {
        $this->actingAs($this->employee)
            ->get(route('leaves.balances', ['year' => 2026]))
            ->assertForbidden();

        $this->actingAs($this->employee)
            ->put(route('leaves.update_balance', $this->balance->id), [
                'remaining_n2' => 0,
                'remaining_n1' => 0,
                'initial_quota' => 12,
                'used_quota' => 0,
                'remaining_quota' => 12,
            ])
            ->assertForbidden();
    }

    public function test_empty_quota_fields_return_validation_error_instead_of_server_error(): void
    {
        $operator = User::factory()->create([
            'role' => 'Operator',
            'is_active' => 1,
        ]);

        $this->actingAs($operator)
            ->put(route('leaves.update_balance', $this->balance->id), [
                'remaining_n2' => '',
                'remaining_n1' => 3,
                'initial_quota' => 12,
                'used_quota' => 0,
                'remaining_quota' => 12,
            ])
            ->assertSessionHasErrors(['remaining_n2']);

        $this->assertSame(2, $this->balance->fresh()->remaining_n2);
    }

    public function test_user_with_manage_leave_balances_permission_can_update(): void
    {
        Permission::firstOrCreate(['name' => 'manage_leave_balances', 'guard_name' => 'web']);

        $staff = User::factory()->create([
            'role' => 'Kepegawaian',
            'is_active' => 1,
        ]);
        $staff->givePermissionTo('manage_leave_balances');

        $this->actingAs($staff)
            ->get(route('leaves.balances', ['year' => 2026]))
            ->assertOk()
            ->assertSee('Edit Kuota');

        $this->actingAs($staff)
            ->put(route('leaves.update_balance', $this->balance->id), [
                'remaining_n2' => 0,
                'remaining_n1' => 5,
                'initial_quota' => 12,
                'used_quota' => 3,
                'remaining_quota' => 9,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(9, $this->balance->fresh()->remaining_quota);
    }
}
