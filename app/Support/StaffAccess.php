<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\Role;
use App\Models\StaffUser;
use Illuminate\Support\Collection;

/**
 * Rules for managing staff and roles:
 *  - nobody can grant a permission they do not hold themselves (no privilege escalation);
 *  - nobody can touch a staff member or role that holds more than they do;
 *  - at least one active staff member always keeps "staff.manage" (no lock-out).
 */
class StaffAccess
{
    public const MANAGE = 'staff.manage';

    /** Built-in roles from RolePermissionSeeder: they can be edited but not deleted (the seeder would recreate them). */
    public const BUILT_IN = ['admin', 'manager', 'accountant', 'operator'];

    /** Area of the admin panel each permission belongs to, by code prefix. */
    private const AREAS = [
        'dashboard' => 'داشبورد', 'reminders' => 'داشبورد',
        'orders' => 'سفارش‌ها و فروش', 'carts' => 'سفارش‌ها و فروش', 'customers' => 'مشتریان',
        'reports' => 'گزارش‌ها',
        'discounts' => 'کدهای تخفیف',
        'products' => 'محصولات و کاتالوگ', 'categories' => 'محصولات و کاتالوگ', 'used_items' => 'محصولات و کاتالوگ', 'comments' => 'محصولات و کاتالوگ',
        'banners' => 'محتوا و بنرها', 'content' => 'محتوا و بنرها',
        'settings' => 'تنظیمات و درگاه‌ها', 'gateways' => 'تنظیمات و درگاه‌ها', 'payments' => 'تنظیمات و درگاه‌ها', 'site' => 'تنظیمات و درگاه‌ها', 'backup' => 'تنظیمات و درگاه‌ها',
        'staff' => 'کارمندان و امنیت',
    ];

    /** @return array<string, Collection<int, Permission>> permissions grouped by area, in menu order */
    public static function grouped(): array
    {
        $order = array_values(array_unique(self::AREAS));
        $groups = Permission::orderBy('id')->get()->groupBy(fn (Permission $p) => self::AREAS[strtok($p->code, '.')] ?? 'سایر');

        return collect($order)->push('سایر')->filter(fn ($g) => $groups->has($g))->mapWithKeys(fn ($g) => [$g => $groups[$g]])->all();
    }

    /** @return Collection<int, string> */
    public static function codes(?StaffUser $u): Collection
    {
        return $u?->role ? $u->role->permissions->pluck('code') : collect();
    }

    /** True when every given permission code is one the actor holds. */
    public static function canGrant(?StaffUser $actor, iterable $codes): bool
    {
        return collect($codes)->diff(self::codes($actor))->isEmpty();
    }

    /** True when the role holds nothing beyond what the actor holds. */
    public static function withinReach(?StaffUser $actor, ?Role $role): bool
    {
        return $role && self::canGrant($actor, $role->permissions->pluck('code'));
    }

    /** Active staff who can manage staff, optionally pretending one staff member or role changed. */
    public static function activeManagers(?int $exceptStaffId = null, ?int $exceptRoleId = null): int
    {
        return StaffUser::where('status', 'active')
            ->when($exceptStaffId, fn ($q) => $q->where('id', '!=', $exceptStaffId))
            ->when($exceptRoleId, fn ($q) => $q->where('role_id', '!=', $exceptRoleId))
            ->whereHas('role.permissions', fn ($q) => $q->where('code', self::MANAGE))
            ->count();
    }
}
