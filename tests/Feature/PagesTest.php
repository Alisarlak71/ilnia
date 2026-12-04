<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Models\ShippingMethod;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PageSeeder::class);
    }

    private function publish(string $slug, array $attributes = []): Page
    {
        $page = Page::where('slug', $slug)->sole();
        $page->update($attributes + ['is_published' => true]);

        return $page;
    }

    public function test_seeder_publishes_requested_pages_and_keeps_panel_edits(): void
    {
        $this->assertSame(['about', 'contact', 'shipping', 'terms'], Page::orderBy('slug')->pluck('slug')->sort()->values()->all());
        $this->assertSame(['about', 'contact', 'terms'], Page::published()->orderBy('slug')->pluck('slug')->all());

        Page::where('slug', 'about')->update(['title' => 'عنوان ویرایش‌شده', 'is_published' => false]);
        $this->seed(PageSeeder::class);

        $page = Page::where('slug', 'about')->sole();
        $this->assertSame('عنوان ویرایش‌شده', $page->title);
        $this->assertFalse($page->is_published);
        $this->assertSame(4, Page::count());
    }

    public function test_unpublished_page_is_404_for_visitors_and_customers(): void
    {
        $this->get('/shipping')->assertNotFound();
        $this->actingAs(User::create(['mobile' => '09121234567']))->get('/shipping')->assertNotFound();
    }

    public function test_admin_can_preview_a_draft(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/shipping')
            ->assertOk()
            ->assertSee('پیش‌نویس')
            ->assertSee('روش ارسال');
    }

    public function test_published_page_renders_markdown_and_meta_description(): void
    {
        $this->publish('about', ['body' => "## تیتر\n\n- **اصالت**", 'meta_description' => 'توضیح نمونه']);

        $this->get('/about')
            ->assertOk()
            ->assertSee('<title>دربارهٔ ایلنیا | ایلنیا</title>', false)
            ->assertSee('<meta name="description" content="توضیح نمونه">', false)
            ->assertSee('<h2>تیتر</h2>', false)
            ->assertSee('<strong>اصالت</strong>', false)
            ->assertDontSee('پیش‌نویس');
    }

    public function test_html_and_javascript_links_in_body_are_not_executed(): void
    {
        $this->publish('terms', ['body' => "<script>alert(1)</script>\n\n[x](javascript:alert(1))"]);

        $this->get('/terms')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_shipping_page_shows_live_cost_from_panel(): void
    {
        ShippingMethod::factory()->create(['name' => 'پست', 'cost' => 60000, 'free_over_weight_grams' => 4000]);
        $this->publish('shipping');

        $this->get('/shipping')
            ->assertSee('هزینهٔ ارسال با پست')
            ->assertSee('۶۰٬۰۰۰ تومان')
            ->assertSee('برای سفارش‌های ۴ کیلوگرم و بیشتر');
    }

    public function test_footer_links_only_published_pages(): void
    {
        $this->get('/')
            ->assertSee(route('pages.contact'))
            ->assertSee(route('pages.about'))
            ->assertSee(route('pages.terms'))
            ->assertDontSee(route('pages.shipping'));

        $this->get('/contact')->assertOk()->assertSee('شماره تماس به‌زودی اضافه می‌شود')
            ->assertSee('href="/account/orders"', false);
        $this->get('/about')->assertOk()->assertSee('به رسم نیاکان');
        $this->get('/terms')->assertOk()->assertSee('نسخهٔ اولیهٔ شرایط خرید');
    }

    public function test_admin_edits_and_publishes_a_page(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $page = Page::where('slug', 'contact')->sole();

        Livewire::test(ListPages::class)->assertCanSeeTableRecords(Page::all());

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['title' => 'تماس با ایلنیا', 'body' => '- **تلفن:** ۰۲۱۰۰۰۰۰۰۰۰', 'is_published' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($page->fresh()->is_published);
        $this->get('/contact')->assertOk()->assertSee('تماس با ایلنیا');
    }

    public function test_pages_cannot_be_created_from_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/pages/create')
            ->assertNotFound();
    }

    public function test_contact_defaults_display_placeholders_without_contact_links(): void
    {
        config(['shop.social' => [], 'shop.support' => []]);
        $html = $this->get('/contact')->assertOk()->assertSee(__('contact.support_pending'))
            ->assertSee(__('contact.social_pending'))->getContent();

        $main = strstr(strstr($html, '<main'), '</main>', true);
        $this->assertStringNotContainsString('href="#"', $main);
        $this->assertStringNotContainsString('href="tel:', $main);
        $this->assertStringNotContainsString('https://wa.me/', $main);
    }

    public function test_admin_can_configure_contact_channels(): void
    {
        $page = Page::where('slug', 'contact')->sole();
        $this->actingAs(User::factory()->admin()->create());

        $edit = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['contact_details' => [
                'phone' => 'bad',
                'whatsapp' => '02123456789',
                'instagram' => 'https://example.com',
            ]])
            ->call('save')
            ->assertHasFormErrors(['contact_details.phone', 'contact_details.whatsapp', 'contact_details.instagram']);

        $edit->fillForm(['contact_details' => [
            'phone' => '(۰۲۱) ۲۳۴۵۶۷۸۹',
            'whatsapp' => '+۹۸ ۹۱۲ ۱۲۳ ۴۵۶۷',
            'instagram' => '@ilnia_sample',
            'telegram' => 'ilnia_support',
            'bale' => 'ilnia_sample',
        ]])->call('save')->assertHasNoFormErrors();

        $this->assertSame('02123456789', $page->fresh()->contact_details['phone']);
        $this->assertSame('09121234567', $page->fresh()->contact_details['whatsapp']);
        $this->assertSame('ilnia_sample', $page->fresh()->contact_details['instagram']);

        $this->get('/contact')->assertOk()
            ->assertSee('href="tel:+982123456789"', false)
            ->assertSee('۰۲۱۲۳۴۵۶۷۸۹')
            ->assertSee('href="https://wa.me/989121234567"', false)
            ->assertSee('href="https://www.instagram.com/ilnia_sample"', false)
            ->assertSee('href="https://t.me/ilnia_support"', false)
            ->assertSee('href="https://ble.ir/ilnia_sample"', false)
            ->assertDontSee(__('contact.phone_pending'));

        $edit->fillForm(['contact_details.phone' => null])->call('save')->assertHasNoFormErrors();
        $this->assertNull($page->fresh()->contact_details['phone']);
    }
}
