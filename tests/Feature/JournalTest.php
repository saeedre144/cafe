<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use Database\Seeders\JournalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JournalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    public function test_sitemap_tracks_visible_catalog_and_excludes_private_routes(): void
    {
        $product = Entry::whereKind('products')->firstOrFail();
        $path = '/products/'.$product->slug;
        $this->get('/sitemap.xml')->assertOk()->assertSee(url($path))->assertSee(url('/blend'))
            ->assertDontSee(url('/admin'))->assertDontSee(url('/cart'))->assertDontSee('/banners/');
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'));
        $product->update(['active' => false]);
        $this->get('/sitemap.xml')->assertOk()->assertDontSee(url($path));
        $this->get('/blend')->assertOk()->assertSee('میکس قهوه خودتو بساز!')->assertSee('ترکیب اختصاصی عربیکا و روبوستا');
    }

    public function test_articles_are_crawlable_and_links_resolve(): void
    {
        $this->seed(JournalSeeder::class);
        $pages = Entry::whereKind('blog')->where('slug', '!=', 'first-blend')->get();
        $this->assertCount(6, $pages);
        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $xml = simplexml_load_string($sitemap);
        $this->assertNotFalse($xml);
        $xml->registerXPathNamespace('sm', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $links = [];
        foreach ($pages as $page) {
            $path = '/blog/'.$page->slug;
            $this->assertCount(1, $xml->xpath('//sm:url[sm:loc="'.url($path).'" and sm:lastmod]'));
            $html = $this->get($path)->assertOk()->assertSee($page->seo_title)->getContent();
            $dom = new \DOMDocument;
            $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new \DOMXPath($dom);
            $this->assertSame(1, $xpath->query('//h1')->length);
            $this->assertSame($page->name, $xpath->evaluate('string(//h1)'));
            $this->assertGreaterThan(2, $xpath->query('//article//h2[@id]')->length);
            $this->assertGreaterThan(0, $xpath->query('//article//h3')->length);
            $this->assertSame(url($path), $xpath->evaluate('string(//link[@rel="canonical"]/@href)'));
            $this->assertSame($page->meta, $xpath->evaluate('string(//meta[@name="description"]/@content)'));
            $this->assertSame($page->gallery[0]['alt'], $xpath->evaluate('string(//article//img/@alt)'));
            $this->assertFileExists(public_path($page->gallery[0]['src']));
            $this->assertSame(0, $xpath->query('//img[not(normalize-space(@alt))]')->length);
            foreach (['/blog/', '/products/'] as $prefix) {
                $this->assertGreaterThan(0, $xpath->query("//article//a[starts-with(@href,'$prefix') and normalize-space()]")->length);
            }
            foreach ($xpath->query('//article//a[starts-with(@href,"/")]') as $a) {
                $links[$a->getAttribute('href')] = true;
            }
            $ld = json_decode($xpath->evaluate('string(//script[@type="application/ld+json"])'), true, 512, JSON_THROW_ON_ERROR);
            [$article,$trail] = $ld['@graph'];
            $this->assertSame('BlogPosting', $article['@type']);
            $this->assertSame($page->name, $article['headline']);
            $this->assertSame(url($path), $article['mainEntityOfPage']['@id']);
            $this->assertSame($page->published_at->toAtomString(), $article['datePublished']);
            $this->assertSame('BreadcrumbList', $trail['@type']);
            $this->assertSame(url($path), $trail['itemListElement'][2]['item']);
        }
        foreach (array_keys($links) as $link) {
            $this->get($link)->assertOk();
        }
    }

    public function test_authoring_and_first_publication(): void
    {
        $this->actingAs(User::factory()->create(['admin' => true]));
        $data = ['name' => 'موضوع نمونه', 'slug' => 'seo-demo', 'active' => false, 'priority' => 1, 'gallery' => [], 'author' => 'نویسنده نمونه', 'seo_title' => 'عنوان جستجو', 'topic' => 'راهنما', 'meta' => 'نمونه', 'body' => '<h1>متن</h1><h2>پرسش</h2><h3>جزییات</h3><a href="/blog/coffee-origin">تاریخ قهوه</a>'];
        $row = $this->postJson('/manage/blog', $data)->assertCreated()->json();
        $this->get('/blog/seo-demo')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('seo-demo');
        $this->travel(2)->days();
        $data['active'] = true;
        $live = $this->postJson('/manage/blog/'.$row['id'], $data)->assertOk()->json();
        $this->assertNotNull($live['published_at']);
        $this->assertNotSame($live['created_at'], $live['published_at']);
        $this->travel(1)->days();
        $data['seo_title'] = 'عنوان دوم';
        $this->postJson('/manage/blog/'.$row['id'], $data)->assertOk()->assertJsonPath('published_at', $live['published_at']);
        $this->get('/blog/seo-demo')->assertSee($data['seo_title'])->assertSee('"@type":"Person"', false)->assertSee('href="/blog/coffee-origin"', false);
        $this->assertStringNotContainsString('<h1>', $live['body']);
    }
}
