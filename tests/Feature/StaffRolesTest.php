<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\StaffUser;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Staff and roles screens: finding them, creating roles/staff, and the anti-escalation / anti-lockout rules. */
class StaffRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function staff(string $role, array $over = []): StaffUser
    {
        return StaffUser::create($over + ['name' => $role, 'mobile' => '0912000'.str_pad((string) (StaffUser::count() + 1), 4, '0', STR_PAD_LEFT),
            'password' => 'a-strong-password-123', 'role_id' => Role::where('code', $role)->value('id'), 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    /** A role that can manage staff but holds nothing else of note. */
    private function hrRole(array $extra = []): Role
    {
        $role = Role::create(['code' => 'hr', 'title' => 'منابع انسانی']);
        $role->permissions()->sync(Permission::whereIn('code', array_merge(['dashboard.view', 'staff.manage', 'orders.view'], $extra))->pluck('id'));

        return $role;
    }

    public function test_admin_sees_staff_and_roles_in_the_menu_and_pages_load(): void
    {
        $admin = $this->staff('admin');
        $this->actingAsStaff($admin)->get('/admin')->assertOk()
            ->assertSee(route('admin.staff.index'))->assertSee(route('admin.roles.index'))->assertSee('نقش‌ها و سطح دسترسی');
        $this->actingAsStaff($admin)->get('/admin/roles')->assertOk()->assertSee('اپراتور')->assertSee('همه دسترسی‌ها');
        $this->actingAsStaff($admin)->get('/admin/roles/create')->assertOk()->assertSee('سفارش‌ها و فروش')->assertSee('name="permissions[]"', false);
        $this->actingAsStaff($admin)->get('/admin/staff')->assertOk()->assertSee(route('admin.roles.index'));
        $this->actingAsStaff($admin)->get('/admin/staff/create')->assertOk()->assertSee('هر نقش به چه بخش‌هایی دسترسی دارد');
    }

    public function test_operator_cannot_reach_staff_or_roles(): void
    {
        $op = $this->staff('operator');
        $this->actingAsStaff($op)->get('/admin')->assertOk()->assertDontSee(route('admin.roles.index'));
        $this->actingAsStaff($op)->get('/admin/roles')->assertForbidden();
        $this->actingAsStaff($op)->get('/admin/staff')->assertForbidden();
        $this->actingAsStaff($op)->post('/admin/roles', ['title' => 'x', 'permissions' => ['staff.manage']])->assertForbidden();
    }

    public function test_admin_creates_a_role_then_a_staff_member_with_it_who_sees_only_those_areas(): void
    {
        $admin = $this->staff('admin');
        $this->actingAsStaff($admin)->post('/admin/roles', ['title' => 'اپراتور فروش', 'permissions' => ['dashboard.view', 'orders.view', 'orders.update']])
            ->assertRedirect(route('admin.roles.index'));
        $role = Role::where('title', 'اپراتور فروش')->firstOrFail();
        $this->assertEqualsCanonicalizing(['dashboard.view', 'orders.view', 'orders.update'], $role->permissions->pluck('code')->all());

        $this->actingAsStaff($admin)->post('/admin/staff', ['name' => 'علی', 'mobile' => '09121112233', 'role_id' => $role->id, 'status' => 'active',
            'password' => 'initial-pass-1234', 'must_change_password' => 1])->assertRedirect(route('admin.staff.index'));
        $ali = StaffUser::where('mobile', '09121112233')->firstOrFail();
        $this->assertTrue($ali->must_change_password);

        $ali->update(['must_change_password' => false, 'two_factor_confirmed_at' => now()]);
        $this->actingAsStaff($ali->fresh())->get('/admin/orders')->assertOk();
        $this->actingAsStaff($ali->fresh())->get('/admin/products')->assertForbidden();
        $this->actingAsStaff($ali->fresh())->get('/admin')->assertOk()->assertDontSee(route('admin.products.index'));
    }

    public function test_editing_a_role_changes_access_and_reseeding_keeps_the_edit(): void
    {
        $admin = $this->staff('admin');
        $operator = Role::where('code', 'operator')->first();
        $this->actingAsStaff($admin)->post("/admin/roles/{$operator->id}", ['title' => 'اپراتور', 'permissions' => ['dashboard.view', 'products.view', 'products.edit']])
            ->assertRedirect();
        $this->seed(RolePermissionSeeder::class);
        $this->assertEqualsCanonicalizing(['dashboard.view', 'products.view', 'products.edit'], $operator->fresh()->permissions->pluck('code')->all());
        $this->assertSame(Permission::count(), Role::where('code', 'admin')->first()->permissions()->count());
    }

    public function test_admin_role_is_locked(): void
    {
        $admin = $this->staff('admin');
        $id = Role::where('code', 'admin')->value('id');
        $this->actingAsStaff($admin)->get("/admin/roles/$id/edit")->assertForbidden();
        $this->actingAsStaff($admin)->post("/admin/roles/$id", ['title' => 'x', 'permissions' => []])->assertForbidden();
        $this->actingAsStaff($admin)->post("/admin/roles/$id/delete")->assertForbidden();
    }

    public function test_cannot_grant_permissions_you_do_not_have(): void
    {
        $hr = $this->staff('admin', ['role_id' => $this->hrRole()->id]);
        // new role with a permission HR lacks
        $this->actingAsStaff($hr)->post('/admin/roles', ['title' => 'x', 'permissions' => ['orders.view', 'settings.manage']])->assertSessionHasErrors('permissions');
        $this->assertNull(Role::where('title', 'x')->first());
        // roles holding more than HR are locked
        $manager = Role::where('code', 'manager')->first();
        $this->actingAsStaff($hr)->get("/admin/roles/{$manager->id}/edit")->assertForbidden();
        // cannot hand out the admin or manager role
        $this->actingAsStaff($hr)->post('/admin/staff', ['name' => 'n', 'mobile' => '09125556677', 'role_id' => $manager->id, 'status' => 'active', 'password' => 'initial-pass-1234'])
            ->assertSessionHasErrors('role_id');
        $this->assertFalse(StaffUser::where('mobile', '09125556677')->exists());
        // cannot edit, reset the password of, or reset 2FA of an admin
        $admin = $this->staff('admin');
        $this->actingAsStaff($hr)->get("/admin/staff/{$admin->id}/edit")->assertForbidden();
        $this->actingAsStaff($hr)->post("/admin/staff/{$admin->id}", ['name' => 'a', 'mobile' => $admin->mobile, 'role_id' => $admin->role_id, 'status' => 'active', 'password' => 'hijacked-pass-1234'])->assertForbidden();
        $this->actingAsStaff($hr)->post("/admin/staff/{$admin->id}/reset-2fa")->assertForbidden();
        // a role within reach is fine
        $this->actingAsStaff($hr)->post('/admin/roles', ['title' => 'بیننده', 'permissions' => ['orders.view']])->assertSessionHasNoErrors();
    }

    public function test_cannot_lock_everyone_out(): void
    {
        $admin = $this->staff('admin');
        // own role/status cannot be changed
        $this->actingAsStaff($admin)->post("/admin/staff/{$admin->id}", ['name' => 'a', 'mobile' => $admin->mobile, 'role_id' => Role::where('code', 'operator')->value('id'), 'status' => 'active'])
            ->assertSessionHasErrors();
        $this->assertSame('admin', $admin->fresh()->role->code);

        // a custom role that is the only one with staff.manage cannot lose it while someone needs it
        $hrRole = $this->hrRole();
        $hr = $this->staff('admin', ['role_id' => $hrRole->id]);
        $this->actingAsStaff($hr)->post("/admin/roles/{$hrRole->id}", ['title' => 'منابع انسانی', 'permissions' => ['dashboard.view', 'orders.view']])
            ->assertSessionHasErrors('permissions');
        $this->assertTrue($hrRole->fresh()->permissions->contains('code', 'staff.manage'));
    }

    public function test_role_in_use_or_built_in_cannot_be_deleted_but_unused_custom_can(): void
    {
        $admin = $this->staff('admin');
        $this->actingAsStaff($admin)->post('/admin/roles/'.Role::where('code', 'operator')->value('id').'/delete')->assertSessionHas('error');
        $used = $this->hrRole();
        $this->staff('admin', ['role_id' => $used->id]);
        $this->actingAsStaff($admin)->post("/admin/roles/{$used->id}/delete")->assertSessionHas('error');
        $free = Role::create(['code' => 'custom_free', 'title' => 'آزمایشی']);
        $this->actingAsStaff($admin)->post("/admin/roles/{$free->id}/delete")->assertRedirect(route('admin.roles.index'));
        $this->assertNull(Role::find($free->id));
    }
}
