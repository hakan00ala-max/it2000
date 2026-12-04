<?php

namespace App\Http\Controllers\Admin;

use App\Models\Role;
use App\Models\StaffUser;
use App\Support\Audit;
use App\Support\Mobile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StaffController extends CrudController
{
    protected string $perm = 'staff.manage';

    protected function cfg(): array
    {
        return [
            'model' => StaffUser::class, 'route' => 'admin.staff', 'title' => 'کارمندان و دسترسی‌ها', 'single' => 'کارمند', 'search' => ['name', 'mobile'], 'with' => ['role'], 'can_delete' => false,
            'columns' => [['label' => 'نام', 'key' => 'name'], ['label' => 'موبایل', 'key' => 'mobile'], ['label' => 'نقش', 'key' => 'role.title'],
                ['label' => 'وضعیت', 'key' => 'status', 'type' => 'map', 'map' => ['active' => 'فعال', 'disabled' => 'غیرفعال']], ['label' => 'آخرین ورود', 'key' => 'last_login_at', 'type' => 'date'],
                ['label' => 'رمز دو مرحله‌ای', 'key' => 'two_factor_confirmed_at', 'type' => 'date']],
            'actions' => [['label' => 'ریست رمز دو مرحله‌ای', 'route' => 'admin.staff.reset2fa', 'class' => 'gray']],
            'fields' => [
                ['name' => 'name', 'label' => 'نام و نام خانوادگی', 'rules' => 'required|max:100'],
                ['name' => 'mobile', 'label' => 'موبایل (نام کاربری ورود)', 'dir' => 'ltr', 'rules' => 'required|max:20'],
                ['name' => 'email', 'label' => 'ایمیل (اختیاری)', 'dir' => 'ltr', 'rules' => 'nullable|email|max:150'],
                ['name' => 'role_id', 'label' => 'نقش', 'type' => 'select', 'rules' => 'required|exists:roles,id', 'options' => fn () => Role::pluck('title', 'id')->all()],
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
        if ($m && $m->id === $this->staffId() && (($data['status'] ?? 'active') !== 'active' || (int) $data['role_id'] !== (int) $m->role_id)) {
            throw ValidationException::withMessages(['status' => 'نمی‌توانید وضعیت یا نقش حساب خودتان را تغییر دهید.']);
        }
        if (! empty($data['password']) && $m && $m->id !== $this->staffId()) {
            $data['must_change_password'] = true;
        }

        return $data;
    }

    public function reset2fa(int $id)
    {
        $u = StaffUser::findOrFail($id);
        $u->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]);
        Audit::log('staff.reset_2fa', $this->staffId(), StaffUser::class, $u->id);

        return back()->with('status', 'رمز دو مرحله‌ای ریست شد؛ کارمند در ورود بعدی دوباره آن را فعال می‌کند.');
    }
}
