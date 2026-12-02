<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class BlogArticleBodyTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_body_keeps_links_and_uploaded_images(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('blog/content/mango.jpg', 'image');

        $post = BlogPost::query()->create([
            'title' => ['en' => 'Photo post', 'ar' => 'صورة'],
            'body' => [
                'en' => '<p>Look at this.</p><img data-id="blog/content/mango.jpg" alt="Mango photo"><p><a href="https://aldawy.example/guide">Guide</a></p>',
                'ar' => '<p>شوف</p>',
            ],
            'is_published' => true,
            'published_at' => now()->subHour(),
        ]);

        $html = $post->bodyHtml('en');

        $this->assertStringContainsString('blog/content/mango.jpg', $html);
        $this->assertStringContainsString('alt="Mango photo"', $html);
        $this->assertStringContainsString('href="https://aldawy.example/guide"', $html);
        $this->assertStringNotContainsString('onclick', $html);

        $this->get('/blog/'.$post->getRouteKey().'?locale=en')
            ->assertOk()
            ->assertSee('Look at this.', false)
            ->assertSee('blog/content/mango.jpg', false)
            ->assertSee('https://aldawy.example/guide', false);
    }
}
