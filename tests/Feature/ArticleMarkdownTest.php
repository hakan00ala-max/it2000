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
            ->expectsOutputToContain('تصویر کپی شد: monitor-panels-comparison.jpg')
            ->doesntExpectOutputToContain('هنوز آپلود نشده')
            ->assertSuccessful();
        Storage::disk('public')->assertExists('articles/monitor-panels-comparison.jpg');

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
            ->assertSee('<small>نویسنده</small><b>میثم علاالدینی</b>', false)
            ->assertSee('{"@context":"https://schema.org","@type":"Article"', false)
            ->assertSee('<h2 id="sec-1">۱. انواع پنل مانیتور', false)
            ->assertSee('<div class="table-wrap"><table>', false)
            ->assertSee('<strong>مانیتور</strong>', false)
            ->assertSee('storage/articles/monitor-panels-comparison.jpg', false)
            ->assertSee('alt="مقایسه بصری کیفیت تصویر و دقت رنگ در سه پنل مانیتور IPS و VA و OLED"', false)
            ->assertDontSee('<h1>', false);                                   // the markdown's own "# title" is not printed again
        $this->assertSame(1, substr_count($res->getContent(), '<h1'));

        // running it again updates the same article instead of adding a second one
        $this->artisan('it2000:import-article', ['file' => [base_path(self::FILE)]])->expectsOutputToContain('به‌روز شد')->assertSuccessful();
        $this->assertSame(1, Article::count());

        $this->get('/blog')->assertOk()->assertSee('راهنمای جامع خرید مانیتور');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/blog/monitor-buying-guide', false);
    }

    public function test_gta_article_imports_with_cover_image_and_link_to_the_monitor_guide(): void
    {
        Storage::fake('public');
        $this->artisan('it2000:import-article', ['file' => [base_path('database/content/articles/gta-vi-guide-and-best-monitors.md')]])
            ->expectsOutputToContain('اضافه شد')
            ->expectsOutputToContain('تصویر شاخص کپی شد: gta-vi-cover-causeway-sunset.webp')
            ->expectsOutputToContain('تصویر کپی شد: gta-vi-vice-city-night.webp')
            ->doesntExpectOutputToContain('هنوز آپلود نشده')
            ->assertSuccessful();

        $a = Article::where('slug', 'gta-vi-guide-and-best-monitors')->firstOrFail();
        $this->assertSame('articles/gta-vi-cover-causeway-sunset.webp', $a->cover_image);
        $this->assertSame('میثم علاالدینی', $a->author_name);
        $this->assertSame('GTA VI', $a->focus_keyword);

        $this->get('/blog/gta-vi-guide-and-best-monitors')->assertOk()
            ->assertSee('class="post-cover" src="'.Storage::disk('public')->url('articles/gta-vi-cover-causeway-sunset.webp'), false)
            ->assertSee('property="og:image"', false)
            ->assertSee('storage/articles/gta-vi-vice-city-night.webp', false)
            ->assertSee('href="/blog/monitor-buying-guide"', false)
            ->assertDontSee('href="/monitor-buying-guide"', false);

        // a missing cover file only warns; the article is still imported
        $dir = sys_get_temp_dir().'/art-'.uniqid();
        mkdir($dir);
        file_put_contents($dir.'/b.md', "---\ntitle: \"بدون کاور\"\nslug: \"no-cover\"\ncover: \"images/none.webp\"\n---\n\nمتن\n");
        $this->artisan('it2000:import-article', ['file' => [$dir.'/b.md']])->expectsOutputToContain('none.webp')->assertSuccessful();
        $this->assertNull(Article::where('slug', 'no-cover')->value('cover_image'));
        @unlink($dir.'/b.md');
        @rmdir($dir);
    }

    public function test_a_missing_image_is_left_out_instead_of_shown_broken(): void
    {
        Storage::fake('public');
        $dir = sys_get_temp_dir().'/art-'.uniqid();
        mkdir($dir);
        file_put_contents($dir.'/a.md', "---\ntitle: \"تست تصویر\"\nslug: \"img-test\"\n---\n\nمتن\n\n![عکس](images/none.jpg)\n");
        $this->artisan('it2000:import-article', ['file' => [$dir.'/a.md']])
            ->expectsOutputToContain('none.jpg')->assertSuccessful();

        $html = $this->get('/blog/img-test')->assertOk()->assertDontSee('none.jpg', false)->getContent();
        $main = strstr(strstr($html, '<main'), '<footer', true); // header has the logo mark, footer may hold the eNamad seal
        $this->assertStringNotContainsString('<img', $main);
        @unlink($dir.'/a.md');
        @rmdir($dir);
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
