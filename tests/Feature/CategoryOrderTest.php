<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    public function test_tabs_can_be_reordered_without_changing_parent_and_default_is_independent()
    {
        $cats = Entry::whereKind('categories')->orderBy('priority')->get();
        $m = $cats->firstWhere('slug', 'mixes');
        $this->assertTrue($cats->first()->is($m));
        $this->get('/')->assertViewHas('state', fn ($s) => $s['homeCategory'] === $m->id);
        $ids = $cats->reverse()->pluck('id')->all();
        $a = $cats->firstWhere('slug', 'arabica');
        $order = ['ids' => $ids, 'default' => $a->id];
        $this->postJson('/manage/category-order', $order)->assertForbidden();
        $this->actingAs(User::factory()->create(['admin' => true]));
        $this->postJson('/manage/category-order', ['ids' => [$ids[0], $ids[0]], 'default' => null])->assertUnprocessable();
        $this->postJson('/manage/category-order', ['ids' => array_slice($ids, 1), 'default' => null])->assertStatus(409);
        $this->postJson('/manage/category-order', $order)->assertOk();
        $this->assertEquals($a->parent_id, $a->fresh()->parent_id);
        $this->get('/')->assertViewHas('state', fn ($s) => $s['homeCategory'] === $a->id && $s['items']->where('kind', 'categories')->pluck('id')->all() === $ids);
        $this->getJson('/manage')->assertJsonPath('homeCategory', $a->id);
        $parent = $cats->firstWhere('slug', 'coffee')->fresh();
        $this->postJson('/manage/categories/'.$parent->id, ['active' => false] + $parent->toArray())->assertOk();
        $this->postJson('/manage/category-order', $order)->assertUnprocessable();
        $this->get('/')->assertViewHas('state', fn ($s) => $s['homeCategory'] === null);
        $this->postJson('/manage/category-order', ['default' => null] + $order)->assertOk();
    }

    public function test_flavors_only_for_origins_and_photo_matches_chocolate_products()
    {
        $originIds = Entry::whereKind('categories')->whereIn('slug', ['arabica', 'robusta'])->pluck('id');
        $this->assertSame(22, Entry::whereKind('products')->whereIn('parent_id', $originIds)->whereNotNull('aroma')->count());
        $this->assertSame(0, Entry::whereKind('products')->whereNotIn('parent_id', $originIds)->whereNotNull('aroma')->count());
        $this->actingAs(User::factory()->create(['admin' => true]));
        foreach (['taaq-a20', 'illy-intenso'] as $slug) {
            $p = Entry::whereSlug($slug)->firstOrFail();
            $this->postJson('/manage/products/'.$p->id, ['initialStock' => $p->stock, 'aroma' => 'آزمون'] + $p->toArray())->assertOk()->assertJsonPath('aroma', null);
            $this->assertEquals($slug === 'taaq-a20' ? 4.5 : 4, $p->fresh()->intensity);
        }
        $this->get('/products/smarties')->assertOk()->assertSee('ام اند ام شکلاتی')->assertSee('mms-chocolate-peanut.webp')->assertDontSee('اسمارتیز نستله');
        $this->get('/products/m-and-ms')->assertOk()->assertSee('ام اند ام بادام‌زمینی');
        $this->get('/blog/buy-chocolate-shiraz')->assertSee('href="/products/smarties"', false)->assertSee('href="/products/m-and-ms"', false);
    }
}
