<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\StaffUser;
use App\Support\Impersonation;
use App\Support\Maintenance;
use App\Support\Totp;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard "close the site for an update" action and admin "sign in as" another staff member or customer. */
class MaintenanceImpersonationTest extends TestCase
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
        return StaffUser::create($over + ['name' => $role.' user', 'mobile' => '0912000'.str_pad((string) (StaffUser::count() + 1), 4, '0', STR_PAD_LEFT),
            'password' => self::PW, 'role_id' => Role::where('code', $role)->value('id'), 'status' => 'active',
            'two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now()]);
    }

    private function code(StaffUser $u): string
    {
        return Totp::code((string) $u->two_factor_secret);
    }

    // ---------- maintenance ----------

    public function test_only_admin_sees_the_maintenance_action(): void
    {
        $this->actingAsStaff($this->staff('admin'))->get('/admin')->assertOk()->assertSee('بستن موقت سایت')->assertSee(route('admin.maintenance.on'));
        $manager = $this->staff('manager');
        $this->actingAsStaff($manager)->get('/admin')->assertOk()->assertDontSee(route('admin.maintenance.on'));
        $this->actingAsStaff($manager)->post('/admin/maintenance/on', ['eta' => 30])->assertForbidden();
        $this->assertFalse(Maintenance::on());
    }

    public function test_admin_closes_the_site_customers_see_the_page_staff_and_panel_still_work_then_reopens(): void
    {
        $admin = $this->staff('admin');
        $this->actingAsStaff($admin)->post('/admin/maintenance/on', ['eta' => 60, 'message' => 'تا یک ساعت دیگر برمی‌گردیم'])->assertRedirect(route('staff.dashboard'));
        $this->assertTrue(Maintenance::on());
        $this->assertDatabaseHas('audit_logs', ['action' => 'maintenance_on', 'staff_id' => $admin->id]);

        // a fresh visitor (no staff session)
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/')->assertStatus(503)->assertSee('به‌زودی با تجربه‌ای بهتر برمی‌گردیم')->assertSee('تا یک ساعت دیگر برمی‌گردیم')->assertSee('بازگشت تقریبی')->assertHeader('Retry-After');
        $this->get('/cart')->assertStatus(503);
        $this->get('/admin/login')->assertOk();                       // panel login stays open
        $this->post('/payment/callback/test')->assertDontSee('به‌زودی با تجربه‌ای بهتر'); // bank return is never blocked

        // signed-in staff browse the site normally, with a notice
        $this->actingAsStaff($admin)->get('/')->assertOk()->assertSee('سایت برای مشتریان بسته است');
        $this->actingAsStaff($admin)->get('/admin')->assertSee('باز کردن سایت');

        $this->actingAsStaff($admin)->post('/admin/maintenance/off')->assertRedirect(route('staff.dashboard'));
        $this->assertFalse(Maintenance::on());
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get('/')->assertOk();
    }

    public function test_admin_can_preview_the_customer_page_while_staying_signed_in(): void
    {
        $this->actingAsStaff($this->staff('admin'))->get('/admin/maintenance/preview')->assertOk()->assertSee('به‌زودی با تجربه‌ای بهتر برمی‌گردیم')->assertSee('پیش‌نمایش برای مدیر');
        $this->actingAsStaff($this->staff('operator'))->get('/admin/maintenance/preview')->assertForbidden();
    }

    public function test_laravel_down_page_uses_the_same_design(): void
    {
        $this->assertStringContainsString('به‌زودی با تجربه‌ای بهتر برمی‌گردیم', view('errors.503')->render());
    }

    // ---------- impersonating staff ----------

    public function test_admin_views_the_panel_as_an_operator_read_only_and_comes_back(): void
    {
        $admin = $this->staff('admin');
        $op = $this->staff('operator', ['name' => 'Sara operator', 'must_change_password' => true]);

        $this->actingAsStaff($admin)->get('/admin/staff')->assertOk()->assertSee(route('impersonate.staff', $op->id));
        $this->actingAsStaff($admin)->get(route('impersonate.staff', $op->id))->assertOk()->assertSee('فقط مشاهده');

        // wrong code: refused and logged
        $this->actingAsStaff($admin)->post(route('impersonate.staff.start', $op->id), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertDatabaseHas('audit_logs', ['action' => 'impersonate_denied', 'staff_id' => $admin->id]);

        $this->actingAsStaff($admin)->post(route('impersonate.staff.start', $op->id), ['code' => $this->code($admin)])->assertRedirect(route('staff.dashboard'));
        $this->assertSame($op->id, auth('staff')->id());
        $this->assertDatabaseHas('audit_logs', ['action' => 'impersonate_staff_start', 'staff_id' => $admin->id, 'subject_id' => $op->id]);

        // sees the operator's panel (not redirected to the operator's password page), with the banner
        $this->get('/admin')->assertOk()->assertSee('بازگشت به حساب خودم')->assertSee('Sara operator')->assertDontSee(route('admin.staff.index'));
        $this->get('/admin/staff')->assertForbidden();
        // view-only: any form submit is refused
        $this->post('/admin/orders/1/status', ['status' => 'shipped'])->assertSessionHas('error');
        $this->post('/admin/password', ['current_password' => self::PW, 'password' => 'An0ther-Passw0rd-y', 'password_confirmation' => 'An0ther-Passw0rd-y'])->assertSessionHas('error');
        $this->assertTrue((bool) $op->fresh()->must_change_password);
        // cannot chain into another impersonation
        $this->get(route('impersonate.customer', Customer::create(['mobile' => '09121111111'])->id))->assertForbidden();

        $this->post(route('impersonate.stop'))->assertRedirect(route('admin.staff.index'));
        $this->assertSame($admin->id, auth('staff')->id());
        $this->assertNull(session(Impersonation::STAFF));
        $this->get('/admin/staff')->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'impersonate_staff_stop', 'staff_id' => $admin->id]);
    }

    public function test_no_impersonating_other_admins_or_yourself_and_non_admins_cannot_impersonate(): void
    {
        $admin = $this->staff('admin');
        $other = $this->staff('admin');
        $this->actingAsStaff($admin)->get('/admin/staff')->assertDontSee(route('impersonate.staff', $other->id))->assertDontSee(route('impersonate.staff', $admin->id));
        $this->actingAsStaff($admin)->post(route('impersonate.staff.start', $other->id), ['code' => $this->code($admin)])->assertForbidden();
        $this->actingAsStaff($admin)->post(route('impersonate.staff.start', $admin->id), ['code' => $this->code($admin)])->assertForbidden();

        $manager = $this->staff('manager');
        $op = $this->staff('operator');
        $this->actingAsStaff($manager)->get(route('impersonate.staff', $op->id))->assertForbidden();
        $this->actingAsStaff($manager)->post(route('impersonate.staff.start', $op->id), ['code' => $this->code($manager)])->assertForbidden();
        $this->assertSame(0, \DB::table('audit_logs')->where('action', 'impersonate_staff_start')->count());
    }

    public function test_return_is_refused_when_the_admin_account_changed_meanwhile(): void
    {
        $admin = $this->staff('admin');
        $op = $this->staff('operator');
        $this->actingAsStaff($admin)->post(route('impersonate.staff.start', $op->id), ['code' => $this->code($admin)]);
        $admin->forceFill(['password' => 'Changed-Passw0rd-z'])->save();

        $this->post(route('impersonate.stop'))->assertRedirect(route('staff.login'));
        $this->assertNull(auth('staff')->user());
    }

    // ---------- impersonating customers ----------

    public function test_admin_views_the_shop_as_a_customer_read_only_and_ends_it(): void
    {
        $admin = $this->staff('admin');
        $c = Customer::create(['mobile' => '09121111111', 'first_name' => 'Ali', 'last_name' => 'Test', 'status' => 'active']);

        $this->actingAsStaff($admin)->get(route('admin.customers.show', $c->id))->assertSee(route('impersonate.customer', $c->id));
        $this->actingAsStaff($admin)->post(route('impersonate.customer.start', $c->id), ['code' => $this->code($admin)])->assertRedirect(route('account'));
        $this->assertSame($c->id, auth('web')->id());
        $this->assertSame($admin->id, auth('staff')->id()); // still the admin in the panel

        $this->get('/account')->assertOk()->assertSee('به‌جای مشتری')->assertSee('پایان و بازگشت به پنل');
        $this->post('/account/profile', ['first_name' => 'Hacked'])->assertSessionHas('error');
        $this->post('/account/addresses', [])->assertSessionHas('error');
        $this->assertSame('Ali', $c->fresh()->first_name);
        // the panel itself keeps working normally
        $this->get('/admin/customers')->assertOk();

        // customer "logout" ends only the customer view
        $this->post('/logout')->assertRedirect(route('admin.customers.show', $c->id));
        $this->assertNull(auth('web')->user());
        $this->assertSame($admin->id, auth('staff')->id());
        $this->assertDatabaseHas('audit_logs', ['action' => 'impersonate_customer_stop', 'staff_id' => $admin->id, 'subject_id' => $c->id]);
    }

    public function test_menu_page_lists_people_to_view_as_and_finds_customers(): void
    {
        $admin = $this->staff('admin');
        $op = $this->staff('operator', ['name' => 'Sara operator']);
        $c = Customer::create(['mobile' => '09121231234', 'first_name' => 'Ali', 'status' => 'active']);

        $this->actingAsStaff($admin)->get('/admin')->assertSee(route('impersonate.index'))->assertSee('ورود به‌جای کاربر');
        $this->actingAsStaff($admin)->get('/admin/impersonate')->assertOk()->assertSee(route('impersonate.staff', $op->id))->assertDontSee(route('impersonate.staff', $admin->id));
        $this->actingAsStaff($admin)->get('/admin/impersonate?q=۱۲۳۱۲۳۴')->assertOk()->assertSee(route('impersonate.customer', $c->id));
        $this->actingAsStaff($op)->get('/admin')->assertDontSee(route('impersonate.index'));
        $this->actingAsStaff($op)->get('/admin/impersonate')->assertForbidden();
    }

    public function test_admin_role_has_the_new_features_even_before_the_permission_migration_ran(): void
    {
        \DB::table('permissions')->whereIn('code', ['site.maintenance', 'staff.impersonate'])->delete();
        $admin = $this->staff('admin');
        $this->actingAsStaff($admin)->get('/admin')->assertSee('بستن موقت سایت')->assertSee(route('impersonate.index'));
    }

    public function test_suspended_customers_cannot_be_impersonated(): void
    {
        $admin = $this->staff('admin');
        $c = Customer::create(['mobile' => '09121111112', 'status' => 'suspended']);
        $this->actingAsStaff($admin)->post(route('impersonate.customer.start', $c->id), ['code' => $this->code($admin)])->assertForbidden();
    }
}
