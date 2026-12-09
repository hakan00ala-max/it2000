<?php

namespace Tests\Feature;

use App\Models\Reminder;
use App\Models\Role;
use App\Models\StaffUser;
use App\Support\Jalali;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dashboard live clock and the reminders section (Jalali dates, days left, repeat, permissions). */
class DashboardRemindersTest extends TestCase
{
    use RefreshDatabase;

    private const PW = 'Str0ng-Passw0rd-x';

    protected function setUp(): void
    {
        parent::setUp();
        // Tuesday 17 Azar 1405, 23:30 in Tehran (20:00 UTC)
        Carbon::setTestNow(Carbon::parse('2026-12-08 20:00:00', 'UTC'));
        $this->seed(RolePermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function staff(string $role): StaffUser
    {
        return StaffUser::create(['name' => $role, 'mobile' => '0912000'.str_pad((string) (StaffUser::count() + 1), 4, '0', STR_PAD_LEFT),
            'password' => self::PW, 'role_id' => Role::where('code', $role)->value('id'), 'status' => 'active', 'two_factor_confirmed_at' => now()]);
    }

    private function reminder(string $due, array $over = []): Reminder
    {
        return Reminder::create($over + ['title' => 'تمدید', 'kind' => 'other', 'due_on' => Jalali::parseDate($due), 'repeat' => 'none', 'warn_days' => 14]);
    }

    public function test_jalali_date_helpers(): void
    {
        $this->assertSame('2026-12-22', Jalali::parseDate('1405/10/01'));
        $this->assertSame('2026-12-22', Jalali::parseDate('۱۴۰۵-۱۰-۱'));
        $this->assertSame('2026-12-22', Jalali::parseDate('2026-12-22'));
        $this->assertNull(Jalali::parseDate('1405/07/31'));   // Mehr has 30 days
        $this->assertNull(Jalali::parseDate('1405/13/01'));
        $this->assertNull(Jalali::parseDate('1405/10/01 10:00'));
        $this->assertNull(Jalali::parseDate('فردا'));
        $this->assertTrue(Jalali::isLeap(1403));
        $this->assertFalse(Jalali::isLeap(1405));
        // 31 Shahrivar + 1 month -> 30 Mehr; 30 Esfand 1403 + 1 year -> 29 Esfand 1404
        $this->assertSame('1405/07/30', Jalali::format(Jalali::addMonths(Jalali::parseDate('1405/06/31'), 1).' 12:00', 'Y/m/d', false));
        $this->assertSame('1404/12/29', Jalali::format(Jalali::addMonths(Jalali::parseDate('1403/12/30'), 12).' 12:00', 'Y/m/d', false));
        $this->assertSame('1406/01/01', Jalali::format(Jalali::addMonths(Jalali::parseDate('1405/12/01'), 1).' 12:00', 'Y/m/d', false));
        $this->assertSame('2026-12-08', Jalali::today());
    }

    public function test_days_left_and_urgency_use_tehran_calendar_days(): void
    {
        $this->assertSame([-2, 'overdue'], [($r = $this->reminder('1405/09/15'))->daysLeft(), $r->urgency()]);
        $this->assertSame(['today', 'امروز'], [($r = $this->reminder('1405/09/17'))->urgency(), $r->remainText()]);
        $this->assertSame(['soon', 'فردا'], [($r = $this->reminder('1405/09/18'))->urgency(), $r->remainText()]);
        $this->assertSame('near', $this->reminder('1405/09/27')->urgency());
        $this->assertSame(['later', '۳۰ روز مانده'], [($r = $this->reminder('1405/10/17'))->urgency(), $r->remainText()]);
        $this->assertSame('سه‌شنبه ۱۷ آذر ۱۴۰۵', $this->reminder('1405/09/17')->dueText());
    }

    public function test_admin_creates_edits_and_deletes_a_reminder_with_a_jalali_date(): void
    {
        $admin = $this->staff('admin');
        $this->actingAsStaff($admin)->get('/admin/reminders/create')->assertOk()->assertSee('تاریخ (شمسی)');
        $this->actingAsStaff($admin)->post('/admin/reminders', ['title' => 'تمدید جواز اینماد', 'kind' => 'enamad', 'due_on' => '۱۴۰۵/۱۰/۰۱',
            'repeat' => 'yearly', 'warn_days' => 30, 'description' => 'از پنل enamad.ir'])->assertRedirect(route('admin.reminders.index'));
        $r = Reminder::firstOrFail();
        $this->assertSame(['2026-12-22', $admin->id, 'yearly'], [$r->due_on->format('Y-m-d'), $r->created_by, $r->repeat]);

        $this->actingAsStaff($admin)->get('/admin/reminders')->assertOk()->assertSee('تمدید جواز اینماد')->assertSee('۱ دی ۱۴۰۵')->assertSee('۱۴ روز مانده');
        $this->actingAsStaff($admin)->get("/admin/reminders/{$r->id}/edit")->assertOk()->assertSee('value="۱۴۰۵/۱۰/۰۱"', false);

        $this->actingAsStaff($admin)->post("/admin/reminders/{$r->id}", ['title' => 'تمدید اینماد', 'kind' => 'enamad', 'due_on' => '1405/31/01',
            'repeat' => 'yearly', 'warn_days' => 30])->assertSessionHasErrors('due_on');
        $this->actingAsStaff($admin)->post("/admin/reminders/{$r->id}", ['title' => 'تمدید اینماد', 'kind' => 'enamad', 'due_on' => '1405/10/05',
            'repeat' => 'yearly', 'warn_days' => 30])->assertRedirect();
        $this->assertSame('2026-12-26', $r->fresh()->due_on->format('Y-m-d'));

        $this->actingAsStaff($admin)->post("/admin/reminders/{$r->id}/delete")->assertRedirect();
        $this->assertSame(0, Reminder::count());
    }

    public function test_done_closes_one_off_and_moves_repeating_reminders(): void
    {
        $admin = $this->staff('admin');
        $once = $this->reminder('1405/09/20');
        $yearly = $this->reminder('1405/09/15', ['repeat' => 'yearly', 'title' => 'هاست']);
        $monthly = $this->reminder('1405/06/31', ['repeat' => 'monthly', 'title' => 'قسط']);

        $this->actingAsStaff($admin)->post("/admin/reminders/{$once->id}/done")->assertRedirect();
        $this->assertNotNull($once->fresh()->done_at);

        $this->actingAsStaff($admin)->post("/admin/reminders/{$yearly->id}/done")->assertSessionHas('status');
        $this->assertSame(['1406/09/15', null], [$yearly->fresh()->jdue('Y/m/d', false), $yearly->fresh()->done_at]);

        // monthly, long overdue: jumps to the first date after today (keeps day 31 -> 30 in autumn months)
        $monthly->complete();
        $this->assertSame('1405/09/30', $monthly->fresh()->jdue('Y/m/d', false));

        // editing the date of a finished one opens it again
        $this->actingAsStaff($admin)->post("/admin/reminders/{$once->id}", ['title' => 'تمدید', 'kind' => 'other', 'due_on' => '1406/09/20', 'repeat' => 'none', 'warn_days' => 14]);
        $this->assertNull($once->fresh()->done_at);
    }

    public function test_dashboard_shows_clock_and_open_reminders_sorted_by_date(): void
    {
        $this->reminder('1405/10/20', ['title' => 'تمدید دامنه it2000.ir', 'kind' => 'domain', 'description' => 'از ایرنیک']);
        $this->reminder('1405/09/15', ['title' => 'پرداخت هزینه هاست', 'kind' => 'hosting']);
        $this->reminder('1405/09/10', ['title' => 'کار تمام‌شده', 'done_at' => now()]);

        $res = $this->actingAsStaff($this->staff('admin'))->get('/admin')->assertOk();
        // clock: Tehran time 23:30 and Jalali date with weekday
        $res->assertSee('id="now-card"', false)->assertSee('۲۳:۳۰:۰۰')->assertSeeInOrder(['سه‌شنبه', '۱۷ آذر ۱۴۰۵', '۸ دسامبر ۲۰۲۶'])->assertSee('data-tz="Asia/Tehran"', false);
        $res->assertSeeInOrder(['یادآورها و کارهای پیش رو', '۲ روز گذشته', 'پرداخت هزینه هاست', '۳۳ روز مانده', 'تمدید دامنه it2000.ir', 'از ایرنیک']);
        $res->assertSee('u-overdue', false)->assertDontSee('کار تمام‌شده')->assertSee(route('admin.reminders.create'));
    }

    public function test_clock_is_in_the_top_bar_of_every_admin_page(): void
    {
        $admin = $this->staff('admin');
        foreach (['/admin/orders', '/admin/products', '/admin/reminders'] as $url) {
            $this->actingAsStaff($admin)->get($url)->assertOk()
                ->assertSeeInOrder(['class="top-title"', 'id="now-card"', '۲۳:۳۰:۰۰', '۱۷ آذر ۱۴۰۵', '۸ دسامبر ۲۰۲۶', 'class="top-user"'], false);
        }
    }

    public function test_emergency_buttons_are_at_the_bottom_of_the_dashboard(): void
    {
        $this->actingAsStaff($this->staff('admin'))->get('/admin')->assertOk()
            ->assertSeeInOrder(['id="reminders"', 'id="heatmap"', 'id="quick-actions"'], false);
    }

    public function test_reminders_need_their_permission(): void
    {
        $this->reminder('1405/09/20', ['title' => 'هزینه هاست سرّی']);
        $op = $this->staff('operator');
        $this->actingAsStaff($op)->get('/admin')->assertOk()->assertSee('id="now-card"', false)
            ->assertDontSee('هزینه هاست سرّی')->assertDontSee(route('admin.reminders.index'));
        $this->actingAsStaff($op)->get('/admin/reminders')->assertForbidden();
        $this->actingAsStaff($op)->post('/admin/reminders', ['title' => 'x', 'kind' => 'other', 'due_on' => '1405/10/01', 'repeat' => 'none', 'warn_days' => 1])->assertForbidden();
        $this->actingAsStaff($op)->post('/admin/reminders/1/done')->assertForbidden();

        $manager = $this->staff('manager');
        $this->actingAsStaff($manager)->get('/admin')->assertSee('هزینه هاست سرّی')->assertSee(route('admin.reminders.index'));
    }
}
