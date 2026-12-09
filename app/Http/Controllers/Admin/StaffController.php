<?php

namespace App\Http\Controllers\Admin;

use App\Models\Role;
use App\Models\StaffUser;
use App\Support\Audit;
use App\Support\Impersonation;
use App\Support\Mobile;
use App\Support\StaffAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StaffController extends CrudController
{
    protected string $perm = 'staff.manage';

    protected function cfg(): array
    {
        return [
            'model' => StaffUser::class, 'route' => 'admin.staff', 'title' => 'کارمندان و مدیران', 'single' => 'کارمند', 'extra_view' => 'admin.roles._staff_help', 'head_link' => ['route' => 'admin.roles.index', 'label' => 'نقش‌ها و سطح دسترسی', 'icon' => 'shield'], 'search' => ['name', 'mobile'], 'with' => ['role.permissions'], 'can_delete' => false,
            'columns' => [['label' => 'نام', 'key' => 'name'], ['label' => 'موبایل', 'key' => 'mobile'], ['label' => 'نقش', 'key' => 'role.title'],
                ['label' => 'وضعیت', 'key' => 'status', 'type' => 'map', 'map' => ['active' => 'فعال', 'disabled' => 'غیرفعال']], ['label' => 'آخرین ورود', 'key' => 'last_login_at', 'type' => 'date'],
                ['label' => 'رمز دو مرحله‌ای', 'key' => 'two_factor_confirmed_at', 'type' => 'date']],
            'actions' => array_values(array_filter([
                ['label' => 'ریست رمز دو مرحله‌ای', 'route' => 'admin.staff.reset2fa', 'class' => 'gray'],
                // view the panel as this person (admin only; never another admin) — rules in App\Support\Impersonation
                staff_can('staff.impersonate') && ! Impersonation::staffSession() ? ['label' => 'ورود به‌جای او', 'route' => 'impersonate.staff', 'link' => true, 'icon' => 'eye',
                    'if' => fn (StaffUser $u) => Impersonation::staffRefusal(auth('staff')->user(), $u) === null] : null,
            ])),
            'fields' => [
                ['name' => 'name', 'label' => 'نام و نام خانوادگی', 'rules' => 'required|max:100'],
                ['name' => 'mobile', 'label' => 'موبایل (نام کاربری ورود)', 'dir' => 'ltr', 'rules' => 'required|max:20'],
                ['name' => 'email', 'label' => 'ایمیل (اختیاری)', 'dir' => 'ltr', 'rules' => 'nullable|email|max:150'],
                ['name' => 'role_id', 'label' => 'نقش', 'type' => 'select', 'rules' => 'required|exists:roles,id', 'options' => fn () => $this->assignableRoles()->pluck('title', 'id')->all(), 'help' => 'هر نقش یعنی یک سطح دسترسی. برای تعیین اینکه هر نقش به چه بخش‌هایی دسترسی دارد، به «نقش‌ها و سطح دسترسی» بروید.'],
                ['name' => 'status', 'label' => 'وضعیت', 'type' => 'select', 'rules' => 'required|in:active,disabled', 'options' => ['active' => 'فعال', 'disabled' => 'غیرفعال']],
                ['name' => 'password', 'label' => 'رمز عبور (حداقل ۱۲ حرف؛ هنگام ویرایش خالی = بدون تغییر)', 'type' => 'password', 'rules' => 'required|min:12'],
                ['name' => 'must_change_password', 'label' => 'در اولین ورود رمز را تغییر دهد', 'type' => 'checkbox', 'default' => true],
            ],
        ];
    }

    protected function prepare(array $data, ?Model $m, Request $r): array
    {
        $mobile = Mobile::normalize((string) ($data['mobile'] ?? ''));
        if (! $mobile) {
            throw ValidationException::withMessages(['mobile' => 'شماره موبایل معتبر نیست.']);
        }
        if (StaffUser::where('mobile', $mobile)->where('id', '!=', $m->id ?? 0)->exists()) {
            throw ValidationException::withMessages(['mobile' => 'این موبایل قبلاً ثبت شده است.']);
        }
        $data['mobile'] = $mobile;
        $newRole = Role::with('permissions')->find($data['role_id']);
        if (! $this->assignableRoles()->contains('id', $newRole?->id)) {
            throw ValidationException::withMessages(['role_id' => 'نمی‌توانید نقشی بدهید که دسترسی‌هایی بیشتر از خودتان دارد.']);
        }
        $staysManager = ($data['status'] ?? 'active') === 'active' && $newRole->permissions->contains('code', StaffAccess::MANAGE);
        if ($m && ! $staysManager && StaffAccess::activeManagers($m->id) === 0) {
            throw ValidationException::withMessages(['role_id' => 'این آخرین مدیر فعال است؛ نمی‌توانید نقش یا وضعیت او را طوری تغییر دهید که کسی نتواند کارمندان را مدیریت کند.']);
        }
        if ($m && $m->id === $this->staffId() && (($data['status'] ?? 'active') !== 'active' || (int) $data['role_id'] !== (int) $m->role_id)) {
            throw ValidationException::withMessages(['status' => 'نمی‌توانید وضعیت یا نقش حساب خودتان را تغییر دهید.']);
        }
        if (! empty($data['password']) && $m && $m->id !== $this->staffId()) {
            $data['must_change_password'] = true;
        }

        return $data;
    }

    public function edit(int $id)
    {
        $this->guardTarget($id);

        return parent::edit($id);
    }

    public function update(Request $r, int $id)
    {
        $this->guardTarget($id);

        return parent::update($r, $id);
    }

    public function reset2fa(int $id)
    {
        $u = $this->guardTarget($id);
        $u->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]);
        Audit::log('staff.reset_2fa', $this->staffId(), StaffUser::class, $u->id);

        return back()->with('status', 'رمز دو مرحله‌ای ریست شد؛ کارمند در ورود بعدی دوباره آن را فعال می‌کند.');
    }

    /** Roles the signed-in staff member may hand out: only ones holding nothing beyond their own access. */
    private function assignableRoles()
    {
        $me = auth('staff')->user()->loadMissing('role.permissions');

        return Role::with('permissions')->orderBy('id')->get()->filter(fn (Role $role) => StaffAccess::withinReach($me, $role))->values();
    }

    /** A staff member whose role holds more than the editor's own (e.g. an admin) is out of reach. */
    private function guardTarget(int $id): StaffUser
    {
        $u = StaffUser::with('role.permissions')->findOrFail($id);
        abort_unless(StaffAccess::withinReach(auth('staff')->user()->loadMissing('role.permissions'), $u->role), 403, 'این کارمند دسترسی‌هایی دارد که شما ندارید.');

        return $u;
    }

    protected function extraData(?Model $m): array
    {
        return ['roleCards' => $this->assignableRoles()];
    }
}
