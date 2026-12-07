<?php

namespace App\Http\Controllers\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\StaffUser;
use App\Support\Audit;
use App\Support\StaffAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Roles and the permissions each one has. Admin role always has everything and is shown read-only. */
class RoleController extends AdminBase
{
    protected string $perm = StaffAccess::MANAGE;

    public function index()
    {
        $roles = Role::with('permissions')->withCount('staff')->orderBy('id')->get();

        return view('admin.roles.index', ['roles' => $roles, 'total' => Permission::count(), 'me' => $this->me()]);
    }

    public function create()
    {
        return $this->form(new Role());
    }

    public function edit(int $id)
    {
        $role = Role::with('permissions')->findOrFail($id);

        return $this->form($role);
    }

    public function store(Request $r)
    {
        return $this->save($r, null);
    }

    public function update(Request $r, int $id)
    {
        return $this->save($r, Role::with('permissions')->findOrFail($id));
    }

    public function destroy(int $id)
    {
        $role = Role::withCount('staff')->findOrFail($id);
        $this->guardEditable($role);
        if (in_array($role->code, StaffAccess::BUILT_IN, true)) {
            return back()->with('error', 'نقش‌های پیش‌فرض حذف نمی‌شوند؛ اگر لازم ندارید، به کسی ندهید.');
        }
        if ($role->staff_count > 0) {
            return back()->with('error', 'این نقش به '.fa($role->staff_count).' کارمند داده شده است. اول نقش آن‌ها را عوض کنید.');
        }
        $role->permissions()->detach();
        $role->delete();
        Audit::log('admin.roles.delete', $this->staffId(), Role::class, $id, ['title' => $role->title]);

        return redirect()->route('admin.roles.index')->with('status', 'نقش حذف شد.');
    }

    private function form(Role $role)
    {
        if ($role->exists) {
            $this->guardEditable($role);
        }

        return view('admin.roles.form', [
            'role' => $role,
            'groups' => StaffAccess::grouped(),
            'mine' => StaffAccess::codes($this->me())->all(),
            'selected' => old('permissions', $role->exists ? $role->permissions->pluck('code')->all() : []),
        ]);
    }

    private function save(Request $r, ?Role $role)
    {
        if ($role) {
            $this->guardEditable($role);
        }
        $in = $r->validate([
            'title' => 'required|string|max:60|unique:roles,title'.($role ? ','.$role->id : ''),
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,code',
        ], ['title.unique' => 'نقشی با این نام وجود دارد.'], ['title' => 'نام نقش', 'permissions' => 'دسترسی‌ها']);

        $codes = collect($in['permissions'] ?? [])->unique()->values();
        if (! StaffAccess::canGrant($this->me(), $codes)) {
            throw ValidationException::withMessages(['permissions' => 'نمی‌توانید دسترسی‌ای بدهید که خودتان ندارید.']);
        }
        if ($role && ! $codes->contains(StaffAccess::MANAGE) && $role->permissions->contains('code', StaffAccess::MANAGE)) {
            if ($this->me()->role_id === $role->id) {
                throw ValidationException::withMessages(['permissions' => 'نمی‌توانید «'.Permission::where('code', StaffAccess::MANAGE)->value('title').'» را از نقش خودتان بردارید؛ دسترسی خودتان قطع می‌شود.']);
            }
            if (StaffAccess::activeManagers(null, $role->id) === 0) {
                throw ValidationException::withMessages(['permissions' => 'دست‌کم یک کارمند فعال باید بتواند کارمندان را مدیریت کند.']);
            }
        }

        $old = $role ? ['title' => $role->title, 'permissions' => $role->permissions->pluck('code')->sort()->values()->all()] : null;
        $role ??= new Role(['code' => 'custom_'.Str::lower(Str::random(10))]);
        $role->title = strip_tags($in['title']);
        $role->save();
        $role->permissions()->sync(Permission::whereIn('code', $codes)->pluck('id'));
        Audit::log('admin.roles.'.($old ? 'update' : 'create'), $this->staffId(), Role::class, $role->id, $old, ['title' => $role->title, 'permissions' => $codes->sort()->values()->all()]);

        return redirect()->route('admin.roles.index')->with('status', 'نقش «'.$role->title.'» ذخیره شد.');
    }

    /** Admin role is fixed; a role with more access than the editor's own is out of reach. */
    private function guardEditable(Role $role): void
    {
        abort_if($role->code === 'admin', 403, 'نقش «ادمین» همیشه همه دسترسی‌ها را دارد و ویرایش نمی‌شود.');
        $role->loadMissing('permissions');
        abort_unless(StaffAccess::withinReach($this->me(), $role), 403, 'این نقش دسترسی‌هایی دارد که شما ندارید.');
    }

    private function me(): StaffUser
    {
        return auth('staff')->user()->loadMissing('role.permissions');
    }
}
