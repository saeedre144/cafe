<?php

namespace Database\Seeders;

use App\Models\Entry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StoreUpdateSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $photo = ['src' => '/media/mms-chocolate-peanut.webp', 'alt' => 'بسته قهوه‌ای ام اند ام شکلاتی کنار بسته زرد بادام‌زمینی', 'type' => 'image'];
            if (DB::table('media')->where('src', $photo['src'])->exists()) {
                return;
            }
            $cats = Entry::whereKind('categories')->get()->keyBy('slug');
            $products = Entry::whereKind('products')->get()->keyBy('slug');
            DB::table('media')->insert($photo);
            $products['smarties']->update(['name' => 'اسمارتیز ام اند ام شکلاتی (قهوه‌ای)', 'meta' => 'M&M’s Chocolate · شکلات با روکش رنگی', 'gallery' => [$photo], 'body' => '<p>این محصول بسته قهوه‌ای شکلاتی M&M’s در تصویر است. برای خرید مدل زرد، <a href="/products/m-and-ms">ام اند ام بادام‌زمینی</a> را ببینید.</p>']);
            $peanut = $products['m-and-ms'];
            $cover = $peanut->gallery[0];
            $cover['alt'] = 'اسمارتیز ام اند ام بادام‌زمینی با بسته زرد';
            $peanut->update(['name' => 'اسمارتیز ام اند ام بادام‌زمینی (زرد)', 'meta' => 'M&M’s Peanut · مغز بادام‌زمینی با روکش شکلاتی', 'gallery' => [$cover, $photo], 'body' => '<p>مدل زرد M&M’s با مغز بادام‌زمینی و روکش شکلاتی رنگی. <a href="/products/smarties">مدل شکلاتی با بسته قهوه‌ای</a> جداگانه عرضه می‌شود.</p>']);
            foreach (['mixes', 'arabica', 'robusta', 'italian-coffee', 'powders', 'chocolate', 'equipment', 'coffee'] as $i => $slug) {
                ($cats[$slug] ?? null)?->update(['priority' => $i + 1]);
            }
            DB::table('sales_settings')->whereId(1)->update(['home_category_id' => $cats['mixes']->id]);
            $notes = json_decode(file_get_contents(__DIR__.'/coffee-notes.json'), true, 512, JSON_THROW_ON_ERROR);
            foreach ($products as $p) {
                if (! in_array($p->parent_id, [$cats['arabica']->id, $cats['robusta']->id])) {
                    if ($p->aroma !== null && in_array($p->parent_id, [$cats['italian-coffee']->id, $cats['mixes']->id])) {
                        $p->update(['aroma' => null]);
                    }

                    continue;
                }
                if (! isset($notes[$p->slug])) {
                    continue;
                }
                $note = $notes[$p->slug]['aroma'];
                if ($p->aroma && $p->aroma === $p->meta) {
                    $p->body = str_replace('یادداشت طعمی این دانه به '.$p->aroma.' نزدیک است. ', '', $p->body);
                    $p->meta = $note;
                }
                $p->aroma = $note;
                $p->save();
            }
            $guide = Entry::whereKind('blog')->whereSlug('arabica-vs-robusta')->first();
            if ($guide) {
                $guide->update(['body' => str_replace('کارامل و سیب قرمز', 'مرکبات و شکلات ملایم', $guide->body)]);
            }
        });
    }
}
