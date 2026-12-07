<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Role;
use App\Models\StaffUser;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Blog articles written in markdown with SEO front matter: import command, admin paste and the public page. */
class ArticleMarkdownTest extends TestCase
{
    use RefreshDatabase;

    private const FILE = 'database/content/articles/monitor-buying-guide.md';

    public function test_import_command_adds_the_monitor_guide_with_seo_fields_and_author(): void
    {
        Storage::fake('public');
        $this->artisan('it2000:import-article', ['file' => [base_path(self::FILE)]])
            ->expectsOutputToContain('اضافه شد')
            ->expectsOutputToContain('monitor-panels-comparison.jpg')
            ->assertSuccessful();

        $a = Article::where('slug', 'monitor-buying-guide')->firstOrFail();
        $this->assertSame('published', $a->status);
        $this->assertSame('markdown', $a->body_format);
        $this->assertSame('میثم علاالدینی', $a->author_name);
        $this->assertSame('راهنمای خرید مانیتور', $a->focus_keyword);
        $this->assertStringContainsString('مانیتور گیمینگ', $a->keywords);
        $this->assertStringStartsWith('راهنمای خرید مانیتور |', $a->meta_title);
        $this->assertStringNotContainsString('---', mb_substr($a->body, 0, 10));

        $res = $this->get('/blog/monitor-buying-guide')->assertOk();
        $res->assertSee('<title>راهنمای خرید مانیتور | بررسی پنل', false)
            ->assertSee('name="description" content="پیش از خرید مانیتور', false)
            ->assertSee('name="keywords"', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('"@type":"Person","name":"میثم علاالدینی"', false)
            ->assertSee('نویسنده: <b>میثم علاالدینی</b>', false)
            ->assertSee('<h2>۱. انواع پنل مانیتور', false)
            ->assertSee('<div class="table-wrap"><table>', false)
            ->assertSee('<strong>مانیتور</strong>', false)
            ->assertDontSee('images/monitor-panels-comparison.jpg', false)  // missing picture is left out, not broken
            ->assertDontSee('<h1>', false);                                   // title is shown once, as the page h1

        // running it again updates the same article instead of adding a second one
        $this->artisan('it2000:import-article', ['file' => [base_path(self::FILE)]])->expectsOutputToContain('به‌روز شد')->assertSuccessful();
        $this->assertSame(1, Article::count());

        $this->get('/blog')->assertOk()->assertSee('راهنمای جامع خرید مانیتور');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/blog/monitor-buying-guide', false);
    }

    public function test_uploaded_image_is_shown_inside_the_article(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/monitor-panels-comparison.jpg', 'x');
        $this->artisan('it2000:import-article', ['file' => [base_path(self::FILE)]])
            ->doesntExpectOutputToContain('هنوز آپلود نشده')->assertSuccessful();

        $this->get('/blog/monitor-buying-guide')->assertOk()
            ->assertSee('storage/articles/monitor-panels-comparison.jpg', false)
            ->assertSee('alt="مقایسه بصری کیفیت تصویر', false);
    }

    public function test_markdown_is_safe_and_plain_text_articles_are_unchanged(): void
    {
        Article::create(['title' => 'تست', 'slug' => 'x', 'status' => 'published', 'body_format' => 'markdown',
            'body' => "متن <script>alert(1)</script>\n\n[لینک](javascript:alert(1)) و <img src=x onerror=alert(1)>"]);
        Article::create(['title' => 'قدیمی', 'slug' => 'old', 'status' => 'published', 'body' => "خط اول\nخط <b>دوم</b>"]);

        $this->get('/blog/x')->assertOk()->assertDontSee('<script>alert', false)->assertDontSee('javascript:alert', false)
            ->assertDontSee('<img src="x"', false)->assertDontSee('<img src=x', false);
        $this->get('/blog/old')->assertOk()->assertSee('خط اول<br />', false)->assertSee('&lt;b&gt;دوم', false);
    }

    public function test_admin_can_paste_the_whole_markdown_file(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = StaffUser::create(['name' => 'ادمین', 'mobile' => '09120000001', 'password' => 'Str0ng-Passw0rd-x',
            'role_id' => Role::where('code', 'admin')->value('id'), 'status' => 'active', 'two_factor_confirmed_at' => now()]);

        $this->actingAsStaff($admin)->post('/admin/articles', [
            'title' => '', 'body' => file_get_contents(base_path(self::FILE)), 'body_format' => 'markdown', 'status' => 'published',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $a = Article::firstOrFail();
        $this->assertSame('monitor-buying-guide', $a->slug);
        $this->assertSame('راهنمای جامع خرید مانیتور و آشنایی با قابلیت‌های کلیدی نمایشگرها', $a->title);
        $this->assertSame('میثم علاالدینی', $a->author_name);
        $this->assertNotNull($a->meta_description);
        $this->assertNotNull($a->published_at);
        $this->actingAsStaff($admin)->get('/admin/articles/'.$a->id.'/edit')->assertOk()->assertSee('نام نویسنده');
    }
}
