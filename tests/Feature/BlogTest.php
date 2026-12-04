<?php

namespace Tests\Feature;

use App\Filament\Resources\BlogCategories\Pages\CreateBlogCategory;
use App\Filament\Resources\BlogCategories\Pages\EditBlogCategory;
use App\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use App\Filament\Resources\BlogPosts\Pages\EditBlogPost;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_published_posts_appear_on_the_blog_category_and_sitemap(): void
    {
        $category = BlogCategory::create(['name' => 'عسل', 'slug' => 'عسل']);
        $draftCategory = BlogCategory::create(['name' => 'دستهٔ پیش‌نویس', 'slug' => 'drafts']);

        $this->get(route('blog.index'))->assertOk()->assertSee(__('blog.empty'));

        $post = $category->posts()->create([
            'title' => 'نگهداری عسل',
            'slug' => 'نگهداری-عسل',
            'body' => "**متن مقاله**\n\n<script>alert(1)</script>",
            'published_at' => now()->subMinute(),
        ]);
        $category->posts()->create(['title' => 'مطلب آینده', 'slug' => 'future', 'body' => 'متن', 'published_at' => now()->addHour()]);
        $draftCategory->posts()->create(['title' => 'مطلب پیش‌نویس', 'slug' => 'draft', 'body' => 'متن']);

        $this->get(route('blog.index'))->assertOk()->assertSee($post->title)
            ->assertDontSee('مطلب آینده')->assertDontSee($draftCategory->name);
        $this->get(route('blog.category', $category->slug))->assertOk()->assertSee($post->title);
        $this->get(route('blog.category', $draftCategory->slug))->assertNotFound();
        $this->get(route('blog.show', $post->slug))->assertOk()
            ->assertSee('<strong>متن مقاله</strong>', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('blog.show', 'draft'))->assertNotFound();
        $this->get(route('blog.show', 'future'))->assertNotFound();
        $this->get(route('sitemap'))->assertOk()->assertSee(route('blog.show', $post->slug))
            ->assertDontSee(route('blog.show', 'draft'))->assertDontSee(route('blog.show', 'future'));
    }

    public function test_admin_can_create_and_publish_a_post_in_a_blog_category(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Storage::fake('public');

        $this->get('/admin/blog-categories')->assertOk();
        $this->get('/admin/blog-posts')->assertOk();

        Livewire::test(CreateBlogCategory::class)
            ->set('data.name', 'نگهداری عسل')
            ->assertSet('data.slug', 'نگهداری-عسل')
            ->call('create')->assertHasNoFormErrors();
        $category = BlogCategory::firstOrFail();
        $cover = UploadedFile::fake()->createWithContent('cover.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jf2kAAAAASUVORK5CYII=',
        ));

        Livewire::test(CreateBlogPost::class)
            ->fillForm([
                'title' => 'مطلب تازه',
                'slug' => 'مطلب-تازه',
                'blog_category_id' => $category->id,
                'body' => 'متن مطلب',
                'cover_path' => [$cover],
                'cover_alt' => 'توضیح عکس',
            ])
            ->call('create')->assertHasNoFormErrors();

        $post = BlogPost::firstOrFail();
        $this->assertNull($post->published_at);
        $this->assertNotNull($post->cover_path);
        Storage::disk('public')->assertExists($post->cover_path);

        Livewire::test(EditBlogPost::class, ['record' => $post->getKey()])
            ->fillForm(['published_at' => now()->subMinute()->format('Y-m-d H:i:s')])
            ->call('save')->assertHasNoFormErrors();

        $this->get(route('blog.show', $post->slug))->assertOk()->assertSee('alt="توضیح عکس"', false);

        Livewire::test(EditBlogCategory::class, ['record' => $category->getKey()])
            ->assertActionHidden(DeleteAction::class);
    }

    public function test_customer_cannot_manage_blog(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/blog-posts')->assertForbidden();
        $this->get('/admin/blog-categories')->assertForbidden();
    }
}
