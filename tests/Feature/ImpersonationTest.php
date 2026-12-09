<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\StaffUser;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** "Sign in as" another staff member or a customer (admin only). */
class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Str0ng-Passw0rd-x';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function staff(string $role, array $over = []): StaffUser
    {
        return StaffUser::create($over + ['name' => 'کارمند '.$role, 'mobile' => '0912000'.str_pad((string) (StaffUser::count() + 1), 4, '0', STR_PAD_LEFT),
            'password' => self::PW, 'role_id' => Role::where('code', $role)->value('id'), 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    public function test_admin_can_act_as_a_staff_member_and_come_back(): void
    {
        $admin = $this->staff('admin');
        $op = $this->staff('operator', ['name' => 'سارا اپراتور']);

        $this->actingAsStaff($admin)->get(route('admin.staff.index'))->assertSee('ورود به جای او');
        $this->post(route('admin.impersonate.staff', $op->id))->assertRedirect(route('staff.dashboard'));
        $this->assertSame($op->id, auth('staff')->id());
        $this->get(route('staff.dashboard'))->assertOk()->assertSee('شما به جای کارمند «سارا اپراتور» وارد شده‌اید')->assertSee('بازگشت به حساب خودم');
        // sees exactly what the operator sees
        $this->get(route('admin.staff.index'))->assertForbidden();

        // their password stays theirs; whatever is done is logged with the real admin's name
        $this->post(route('staff.password.update'), ['password' => 'x'])->assertRedirect(route('staff.dashboard'));
        \App\Support\Audit::log('order_status', $op->id);
        $this->assertStringContainsString($admin->name, DB::table('audit_logs')->where('action', 'order_status')->value('new_values'));

        $this->post(route('admin.impersonate.stop'))->assertRedirect(route('admin.staff.index'));
        $this->assertSame($admin->id, auth('staff')->id());
        $this->get(route('admin.staff.index'))->assertOk()->assertDontSee('بازگشت به حساب خودم');
        $this->assertSame(2, DB::table('audit_logs')->whereIn('action', ['impersonate_start', 'impersonate_stop'])->where('staff_id', $admin->id)->count());
    }

    public function test_refusals(): void
    {
        $admin = $this->staff('admin');
        $other = $this->staff('admin');
        $off = $this->staff('operator', ['status' => 'disabled']);
        $manager = $this->staff('manager');
        $op = $this->staff('operator');

        $this->actingAsStaff($admin)->post(route('admin.impersonate.staff', $other->id))->assertSessionHas('error');
        $this->post(route('admin.impersonate.staff', $admin->id))->assertSessionHas('error');
        $this->post(route('admin.impersonate.staff', $off->id))->assertSessionHas('error');
        $this->assertSame($admin->id, auth('staff')->id());

        // a manager cannot use it at all
        $this->actingAsStaff($manager)->post(route('admin.impersonate.staff', $op->id))->assertSessionHas('error');
        $this->assertSame($manager->id, auth('staff')->id());
        $c = Customer::create(['mobile' => '09121111111']);
        $this->post(route('admin.impersonate.customer', $c->id))->assertSessionHas('error');
        $this->assertNull(auth('web')->user());
    }

    public function test_admin_can_see_the_shop_as_a_customer(): void
    {
        $admin = $this->staff('admin');
        $c = Customer::create(['mobile' => '09121111111', 'first_name' => 'مریم', 'last_name' => 'رضایی']);

        $this->actingAsStaff($admin)->get(route('admin.customers.show', $c->id))->assertSee('ورود به سایت به جای این مشتری');
        $this->post(route('admin.impersonate.customer', $c->id))->assertRedirect(route('account'));
        $this->assertSame($c->id, auth('web')->id());
        $this->get(route('account'))->assertOk()->assertSee('شما به جای مشتری «مریم رضایی» وارد شده‌اید');

        // the customer "log out" button ends the impersonation and keeps the admin signed in
        $this->post(route('logout'))->assertRedirect(route('admin.customers.show', $c->id));
        $this->assertNull(auth('web')->user());
        $this->assertSame($admin->id, auth('staff')->id());
        $this->get(route('staff.dashboard'))->assertOk();
    }

    public function test_suspended_customer_is_refused(): void
    {
        $c = Customer::create(['mobile' => '09121111111', 'status' => 'suspended']);
        $this->actingAsStaff($this->staff('admin'))->post(route('admin.impersonate.customer', $c->id))->assertSessionHas('error');
        $this->assertNull(auth('web')->user());
    }
}
