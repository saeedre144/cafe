<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutVite();
    }

    private function admin()
    {
        return $this->actingAs(User::factory()->create(['admin' => true]));
    }

    public function test_order_stock_and_invoice()
    {
        $p = Entry::whereSlug('colombia')->first();
        $ch = Entry::whereSlug('nutella-650')->first();
        $order = ['key' => (string) Str::uuid(), 'name' => 'تست', 'email' => 'a@example.org', 'phone' => '09120000000', 'province' => 'فارس', 'city' => 'شیراز', 'postal' => '1234567890', 'address' => 'خیابان تست کوچه دوم', 'lines' => [['id' => $p->id, 'qty' => 250], ['id' => $p->id, 'qty' => 100, 'blend' => (string) Str::uuid()], ['id' => $ch->id, 'qty' => 2]], 'total' => 1];
        $this->postJson('/orders', $order)->assertStatus(409);
        $this->assertEquals(25000, $p->fresh()->stock);
        $order['total'] = 4582750;
        $this->postJson('/orders', $order)->assertOk()->assertJsonPath('total', 4582750);
        $this->postJson('/orders', $order)->assertOk();
        $this->assertDatabaseCount('orders', 1);
        $this->assertEquals(24650, $p->fresh()->stock);
        $this->assertEquals(10, $ch->fresh()->stock);
        $order['key'] = (string) Str::uuid();
        $order['lines'][2]['qty'] = 11;
        $this->postJson('/orders', $order)->assertUnprocessable();
        $this->assertEquals(24650, $p->fresh()->stock);
        $this->getJson('/manage')->assertForbidden();
        $this->admin()->getJson('/manage')->assertJsonPath('orders.0.lines.1.qty', 100);
        foreach (['packing', 'cancelled', 'cancelled'] as $s) {
            $this->postJson('/manage/orders/1', ['status' => $s])->assertOk();
        }
        $this->assertEquals(25000, $p->fresh()->stock);
        $this->assertEquals(12, $ch->fresh()->stock);
    }

    public function test_campaign_checkout_grind_notes_and_invoice()
    {
        $this->travelTo(Carbon::parse('2026-12-22 12:00:00', 'Asia/Tehran'));
        $deal = ['name' => 'یلدا', 'minimum' => 566500, 'percent' => 20, 'starts' => '2026-12-22 12:00', 'ends' => '2026-12-22 13:00', 'active' => true];
        $this->postJson('/manage/campaigns', $deal)->assertForbidden();
        $this->admin()->postJson('/manage/campaigns', ['ends' => $deal['starts']] + $deal)->assertUnprocessable();
        $this->postJson('/manage/campaigns', $deal)->assertOk();
        foreach ([['percent' => 10], ['percent' => 50, 'minimum' => 566501], ['percent' => 65, 'active' => false], ['percent' => 70, 'starts' => '2026-12-22 12:01']] as $override) {
            $this->postJson('/manage/campaigns', $override + $deal)->assertOk();
        }
        $this->getJson('/campaigns')->assertJsonCount(3);
        $coffee = Entry::whereSlug('colombia')->firstOrFail();
        $mix = Entry::whereSlug('taaq-a20')->firstOrFail();
        $powder = Entry::whereSlug('powder-masala')->firstOrFail();
        foreach ([$mix, $powder] as $entry) {
            $entry->update(['inquiry' => false, 'price' => 500000, 'stock' => 3000]);
        }
        $order = ['key' => (string) Str::uuid(), 'name' => 'تست', 'email' => 'a@example.org', 'phone' => '09120000000', 'province' => 'فارس', 'city' => 'شیراز', 'postal' => '1234567890', 'address' => 'خیابان تست کوچه دوم', 'note' => 'آسیاب موکاپات برای میکس طاق', 'lines' => [['id' => $coffee->id, 'qty' => 100], ['id' => $mix->id, 'qty' => 500, 'grind' => 'moka'], ['id' => $powder->id, 'qty' => 300]], 'total' => 453200];
        $this->postJson('/orders', ['note' => str_repeat('ن', 501)] + $order)->assertUnprocessable();
        $this->postJson('/orders', ['total' => 566500] + $order)->assertStatus(409);
        $this->assertEquals(3000, $powder->fresh()->stock);
        $this->postJson('/orders', $order)->assertOk()->assertJsonPath('total', 453200);
        $this->assertEquals(2700, $powder->fresh()->stock);
        $this->assertEquals(2500, $mix->fresh()->stock);
        $this->postJson('/manage/campaigns/1', ['active' => false] + $deal)->assertOk();
        $this->getJson('/campaigns')->assertJsonCount(2);
        $this->deleteJson('/manage/campaigns/1')->assertOk();
        $this->travel(60)->minutes();
        $this->getJson('/campaigns')->assertJsonCount(0);
        $this->getJson('/manage')->assertJsonPath('orders.0.campaign', 'یلدا')->assertJsonPath('orders.0.saving', 113300)->assertJsonPath('orders.0.note', $order['note'])->assertJsonPath('orders.0.lines.0.grind', 'whole')->assertJsonPath('orders.0.lines.1.grind', 'moka')->assertJsonPath('orders.0.lines.2.grind', null);
        $order['key'] = (string) Str::uuid();
        $this->postJson('/orders', $order)->assertStatus(409);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_powder_limits_and_custom_grind()
    {
        $p = Entry::whereSlug('powder-karak')->firstOrFail();
        $p->update(['inquiry' => false, 'price' => 100000, 'stock' => 7000]);
        $order = ['key' => (string) Str::uuid(), 'name' => 'تست', 'email' => 'a@example.org', 'phone' => '09120000000', 'province' => 'فارس', 'city' => 'شیراز', 'postal' => '1234567890', 'address' => 'خیابان تست کوچه دوم', 'total' => 310000];
        foreach ([['qty' => 50], ['qty' => 3100], ['qty' => 100, 'grind' => 'home']] as $line) {
            $this->postJson('/orders', ['lines' => [['id' => $p->id] + $line]] + $order)->assertUnprocessable();
        }
        $this->postJson('/orders', ['lines' => [['id' => $p->id, 'qty' => 100], ['id' => $p->id, 'qty' => 3000]]] + $order)->assertOk();
        $a = Entry::whereSlug('colombia')->firstOrFail();
        $blend = ['id' => $a->id, 'blend' => (string) Str::uuid(), 'qty' => 100, 'grind' => 'home'];
        $order['key'] = (string) Str::uuid();
        $order['total'] = 333000;
        $this->postJson('/orders', ['lines' => [$blend, ['grind' => 'moka'] + $blend]] + $order)->assertUnprocessable();
        $this->postJson('/orders', ['lines' => [$blend, $blend]] + $order)->assertOk();
        $this->admin()->getJson('/manage')->assertJsonPath('orders.0.lines.0.grind', 'home');
    }

    public function test_content_and_media()
    {
        $this->admin();
        $parent = Entry::whereSlug('coffee')->first();
        $child = Entry::whereSlug('arabica')->first();
        $this->postJson('/manage/categories/'.$parent->id, ['parent_id' => $child->id] + $parent->toArray())->assertUnprocessable();
        $this->deleteJson('/manage/entry/'.$parent->id)->assertUnprocessable();
        $this->postJson('/manage/categories', ['name' => 'زیر دسته', 'active' => true, 'parent_id' => $child->id, 'gallery' => [], 'priority' => 1])->assertCreated();
        $m = $this->post('/manage/media', ['file' => UploadedFile::fake()->image('test.jpg', 400, 300)], ['Accept' => 'application/json'])->assertOk()->json();
        $this->assertFileExists(public_path($m['src']));
        $data = ['name' => 'نام تست', 'active' => true, 'priority' => 0, 'gallery' => [$m], 'body' => '<h2>عنوان</h2><p><a href="/products/brazil">لینک</a></p><script>alert(1)</script><img src="/media/0.webp" onerror="bad">'];
        $r = $this->postJson('/manage/blog', $data)->assertCreated()->json();
        $this->assertStringContainsString('عنوان', $r['body']);
        $this->assertStringContainsString('href="/products/brazil"', $r['body']);
        $this->assertStringNotContainsString('onerror', $r['body']);
        $this->get('/blog/'.$r['slug'])->assertOk()->assertSee('عنوان');
        $this->deleteJson('/manage/media/'.$m['id'])->assertUnprocessable();
        $this->deleteJson('/manage/entry/'.$r['id'])->assertOk();
        $this->deleteJson('/manage/media/'.$m['id'])->assertOk();
        $p = Entry::whereSlug('colombia')->first();
        $this->postJson('/manage/products/'.$p->id, $p->toArray() + ['initialStock' => $p->stock])->assertOk();
    }

    public function test_review()
    {
        $p = Entry::whereSlug('first-blend')->first();
        $this->get('/captcha')->assertOk();
        $d = ['name' => 'تست', 'email' => 'private@example.org', 'text' => 'تست دیدگاه', 'entry_id' => $p->id, 'captcha' => 'abcd'];
        $this->withSession(['challenge' => ['ABCD', time()]])->postJson('/comments', $d)->assertOk();
        $this->postJson('/comments', $d)->assertUnprocessable();
        $this->get('/blog/first-blend')->assertViewHas('state', fn ($s) => count($s['comments']) === 0);
        $this->admin()->postJson('/manage/comments/1', ['approved' => true, 'reply' => 'درود'])->assertOk();
        $this->get('/blog/first-blend')->assertViewHas('state', fn ($s) => $s['comments'][0]->reply === 'درود')->assertDontSee('private@example.org');
    }

    public function test_video_and_banner()
    {
        $this->admin();
        $m = $this->post('/manage/media', ['file' => UploadedFile::fake()->create('sample.mp4', 80, 'video/mp4')], ['Accept' => 'application/json'])->assertOk()->json();
        $this->assertSame('video', $m['type']);
        $p = Entry::whereSlug('india')->first();
        $gallery = [...$p->gallery, $m];
        $this->postJson('/manage/products/'.$p->id, ['gallery' => $gallery, 'initialStock' => $p->stock] + $p->toArray())->assertOk()->assertJsonPath('gallery.1.type', 'video');
        $this->postJson('/manage/products/'.$p->id, $p->toArray() + ['initialStock' => $p->stock])->assertOk();
        $this->deleteJson('/manage/media/'.$m['id'])->assertOk();
        $banner = Entry::whereKind('banners')->first();
        $this->postJson('/manage/banners/'.$banner->id, ['priority' => 3, 'link' => url('/blend')] + $banner->toArray())->assertOk()->assertJsonPath('priority', 3)->assertJsonPath('link', '/blend');
        $this->get('http://taaqcafe.ir/')->assertViewHas('state', fn ($s) => $s['menu'] === 'https://menu.taaqcafe.ir');
    }

    public function test_pause_and_price_privacy()
    {
        $this->postJson('/manage/settings', ['inquiry' => true])->assertForbidden();
        $this->admin()->postJson('/manage/settings', ['inquiry' => true])->assertOk();
        $this->get('/products/colombia')->assertDontSee('1850000')->assertDontSee('16650000')->assertDontSee('1,665,000')->assertViewHas('state', fn ($s) => $s['paused'] && $s['items']->where('kind', 'products')->every(fn ($p) => $p->price === null));
        $p = Entry::whereSlug('colombia')->first();
        $order = ['key' => (string) Str::uuid(), 'name' => 'تست', 'email' => 'contact@example.org', 'phone' => '09120000000', 'province' => 'فارس', 'city' => 'شیراز', 'postal' => '1234567890', 'address' => 'خیابان تست کوچه دوم', 'lines' => [['id' => $p->id, 'qty' => 100, 'blend' => (string) Str::uuid()]], 'total' => 166500];
        $this->postJson('/orders', $order)->assertStatus(409);
        $this->postJson('/manage/settings', ['inquiry' => false])->assertOk();
        $this->assertEquals(1850000, $p->fresh()->price);
        $this->assertTrue(Entry::whereSlug('twix')->first()->inquiry);
        foreach ([['available' => false], ['inquiry' => true], ['expires_on' => '2020-01-01']] as $mode) {
            $p->update($mode + ['available' => true, 'inquiry' => false]);
            $this->postJson('/orders', $order)->assertUnprocessable();
        }
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_fields()
    {
        $this->admin();
        $p = Entry::whereSlug('twix')->first();
        $data = $p->toArray() + ['initialStock' => 0];
        $data['price'] = null;
        $data['expires_on'] = '2028-09-05';
        $data['produced_on'] = '2028-01-01';
        $data['intensity'] = 3.5;
        $this->postJson('/manage/products/'.$p->id, $data)->assertOk()->assertJsonPath('intensity', 3.5);
        $data['intensity'] = 3.6;
        $this->postJson('/manage/products/'.$p->id, $data)->assertUnprocessable();
        $data['intensity'] = null;
        $data['expires_on'] = '2026-01-01';
        $this->postJson('/manage/products/'.$p->id, $data)->assertUnprocessable();
    }
}
