<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BlogTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_lists_published_posts_and_hides_drafts(): void
    {
        $published = BlogPost::query()->create([
            'title' => ['en' => 'Mango season', 'ar' => 'موسم المانجو'],
            'excerpt' => ['en' => 'How to pick a ripe mango.', 'ar' => 'إزاي تختار مانجو مستوية.'],
            'body' => [
                'en' => '<p onclick="alert(1)">Smell the stem.</p><p><a href="https://aldawy.example/mango">Ripe mango</a></p><img src="https://aldawy.example/mango.jpg" alt="Mango photo">',
                'ar' => '<p>شم العنق.</p>',
            ],
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);
        BlogPost::query()->create([
            'title' => ['en' => 'Secret draft', 'ar' => 'مسودة سرية'],
            'body' => ['en' => '<p>Not yet.</p>', 'ar' => '<p>لسه.</p>'],
            'is_published' => false,
        ]);

        $this->get('/?locale=en')
            ->assertOk()
            ->assertSee('Mango season')
            ->assertDontSee('Secret draft');

        $this->get('/blog?locale=en')
            ->assertOk()
            ->assertSee('Mango season')
            ->assertSee('How to pick a ripe mango.')
            ->assertDontSee('Secret draft');

        $this->get('/blog?locale=ar')
            ->assertOk()
            ->assertSee('موسم المانجو');

        $this->get('/blog/'.$published->getRouteKey().'?locale=en')
            ->assertOk()
            ->assertSee('Smell the stem.');

        $html = $published->fresh()->bodyHtml('en');
        $this->assertStringContainsString('Smell the stem.', $html);
        $this->assertStringContainsString('href="https://aldawy.example/mango"', $html);
        $this->assertStringContainsString('src="https://aldawy.example/mango.jpg"', $html);
        $this->assertStringNotContainsString('onclick', $html);

        $this->get('/blog/secret-draft?locale=en')->assertNotFound();
    }

    public function test_guests_can_comment_and_author_date_and_seo_can_be_controlled(): void
    {
        $post = BlogPost::query()->create([
            'title' => ['en' => 'Citrus notes', 'ar' => 'ملاحظات الحمضيات'],
            'author_name' => 'Hidden Writer',
            'show_author' => false,
            'show_date' => false,
            'is_published' => true,
            'published_at' => '2020-01-15 10:00:00',
        ]);
        $post->seo()->create([
            'title' => 'Citrus search title',
            'description' => 'How to choose citrus.',
            'canonical_url' => 'https://al-dawy.com/blog/citrus-notes',
            'robots' => 'noindex, nofollow',
        ]);
        $post->comments()->create([
            'author_name' => 'Spam',
            'body' => 'Buy this now',
            'is_visible' => false,
        ]);

        $this->get('/blog/'.$post->getRouteKey().'?locale=en')
            ->assertOk()
            ->assertDontSee('Hidden Writer')
            ->assertDontSee('15 January 2020')
            ->assertDontSee('Buy this now')
            ->assertSee('Citrus search title', false)
            ->assertSee('noindex, nofollow', false)
            ->assertSee('https://al-dawy.com/blog/citrus-notes', false);

        $this->post('/blog/'.$post->getRouteKey().'/comments', [
            'author_name' => 'Nour',
            'body' => 'Sweet oranges this week.',
        ])->assertRedirect();

        $this->get('/blog/'.$post->getRouteKey().'?locale=en')
            ->assertOk()
            ->assertSee('Nour')
            ->assertSee('Sweet oranges this week.');
    }
}
