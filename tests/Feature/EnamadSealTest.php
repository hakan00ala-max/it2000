<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\StaffUser;
use App\Support\Enamad;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** eNamad trust seal: pasted in admin settings, only id/Code kept, rebuilt in the footer of every page. */
class EnamadSealTest extends TestCase
{
    use RefreshDatabase;

    private const SNIPPET = "<a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=9160431&Code=ZodqGF0kiC4ZyqufgrxwY420YYU4VeLh'><img referrerpolicy='origin' src='https://trustseal.enamad.ir/logo.aspx?id=9160431&Code=ZodqGF0kiC4ZyqufgrxwY420YYU4VeLh' alt='' style='cursor:pointer' code='ZodqGF0kiC4ZyqufgrxwY420YYU4VeLh'></a>";

    private function admin(): StaffUser
    {
        config(['it2000.staff.two_factor_required' => false]);
        $this->seed(RolePermissionSeeder::class);

        return StaffUser::create(['name' => 'admin', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'must_change_password' => false]);
    }

    private function footer(string $url = '/'): string
    {
        $html = $this->get($url)->assertOk()->getContent();

        return substr($html, strpos($html, '<footer'));
    }

    public function test_parse_accepts_the_enamad_snippet_and_its_link(): void
    {
        $want = ['id' => '9160431', 'code' => 'ZodqGF0kiC4ZyqufgrxwY420YYU4VeLh'];
        $this->assertSame($want, Enamad::parse(self::SNIPPET));
        $this->assertSame($want, Enamad::parse(htmlspecialchars(self::SNIPPET))); // pasted as escaped text
        $this->assertSame($want, Enamad::parse('https://trustseal.enamad.ir/?id=9160431&Code=ZodqGF0kiC4ZyqufgrxwY420YYU4VeLh'));
    }

    public function test_parse_rejects_other_hosts_and_bad_values(): void
    {
        $this->assertNull(Enamad::parse(''));
        $this->assertNull(Enamad::parse("<a href='https://evil.example/?id=1&Code=abcdefgh123'>x</a>"));
        $this->assertNull(Enamad::parse("<a href='https://trustseal.enamad.ir.evil.example/?id=1&Code=abcdefgh123'>x</a>"));
        $this->assertNull(Enamad::parse('https://trustseal.enamad.ir/?id=1&Code=abc"onerror=alert(1)'));
        $this->assertNull(Enamad::parse('https://trustseal.enamad.ir/?id=abc&Code=abcdefgh123'));
        $this->assertNull(Enamad::parse('<script>alert(1)</script>'));
    }

    public function test_migration_prefills_the_seal_and_it_shows_in_the_footer_of_every_page(): void
    {
        // RefreshDatabase ran all migrations, including the prefill one
        $this->assertSame('9160431', Setting::get('enamad_id'));

        foreach (['/', '/contact', '/blog'] as $url) {
            $footer = $this->footer($url);
            $this->assertStringContainsString('href="https://trustseal.enamad.ir/?id=9160431&amp;Code=ZodqGF0kiC4ZyqufgrxwY420YYU4VeLh"', $footer, $url);
            $this->assertStringContainsString('src="https://trustseal.enamad.ir/logo.aspx?id=9160431&amp;Code=ZodqGF0kiC4ZyqufgrxwY420YYU4VeLh"', $footer, $url);
            $this->assertStringContainsString('referrerpolicy="origin"', $footer, $url);
            $this->assertStringContainsString('alt="نماد اعتماد الکترونیکی (اینماد)"', $footer, $url);
        }
    }

    public function test_admin_pastes_changes_and_removes_the_seal(): void
    {
        $admin = $this->admin();
        $this->actingAsStaff($admin)->get('/admin/settings')->assertOk()->assertSee('نماد اعتماد الکترونیکی (اینماد)')->assertSee('9160431');

        // anything besides the id/Code is dropped: injected attributes/scripts never reach the page
        $evil = "<a href='https://trustseal.enamad.ir/?id=123456&Code=AbCdEf123456' onclick='alert(1)'><img src='https://trustseal.enamad.ir/logo.aspx?id=123456&Code=AbCdEf123456' onerror='alert(2)'></a><script>alert(3)</script>";
        $this->actingAsStaff($admin)->post('/admin/settings/trust', ['enamad' => $evil])->assertRedirect('/admin/settings')->assertSessionHasNoErrors();
        $this->assertSame('123456', Setting::get('enamad_id'));
        $this->assertSame('AbCdEf123456', Setting::get('enamad_code'));
        $footer = $this->footer();
        $this->assertStringContainsString('trustseal.enamad.ir/?id=123456&amp;Code=AbCdEf123456', $footer);
        $this->assertStringNotContainsString('alert(', $footer);
        $this->assertStringNotContainsString('9160431', $footer);

        // invalid text: error, nothing changed
        $this->actingAsStaff($admin)->post('/admin/settings/trust', ['enamad' => '<iframe src="https://evil.example"></iframe>'])->assertSessionHasErrors('enamad');
        $this->assertSame('123456', Setting::get('enamad_id'));

        // blank removes it
        $this->actingAsStaff($admin)->post('/admin/settings/trust', ['enamad' => ''])->assertRedirect('/admin/settings');
        $this->assertStringNotContainsString('trustseal.enamad.ir', $this->footer());
    }
}
