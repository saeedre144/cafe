<?php

namespace Database\Seeders;

use App\Models\Entry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ShopSeeder extends Seeder
{
    private function gallery(string $name, string $image): array
    {
        $photo = ['src' => "/media/$image.webp", 'type' => 'image', 'alt' => $name];
        DB::table('media')->insertOrIgnore($photo);

        return [$photo];
    }

    private function add($slug, $name, $image, $meta, $parent_id = null, $extra = []): Entry
    {
        $kind = $parent_id ? 'products' : 'categories';

        return Entry::firstOrCreate(compact('kind', 'slug'), compact('name', 'parent_id', 'meta') + $extra + ['body' => '<p>'.e($meta).'</p>', 'gallery' => $this->gallery($name, $image), 'inquiry' => (bool) $parent_id]);
    }

    public function run(): void
    {
        DB::transaction(function () {
            if (Entry::where('kind', 'categories')->whereSlug('mixes')->exists()) {
                return;
            }
            $categories = Entry::where('kind', 'categories')->get()->keyBy('slug');
            $foreign = $categories['chocolate'];
            $foreign->update(['name' => 'شکلات و محصولات خارجی', 'gallery' => $this->gallery('شکلات و محصولات خارجی', 'retail-nutella-650'), 'body' => '<p>شکلات، قهوه فوری و کره بادام‌زمینی از برندهای خارجی.</p>']);
            $categories['italian-coffee']->update(['gallery' => $this->gallery('قهوه‌های برند', 'retail-lavazza-oro')]);
            $profiles = [
                'amico-blue' => 3.5,
                'amico-black' => 4.5,
                'illy-classico' => 3,
                'illy-intenso' => 4,
                'joker' => 4.5,
                'caracas' => 4,
                'pellini-cremoso' => 3.5,
                'intenso-blue' => 4,
                'intenso-yellow' => 5,
                'intenso-white' => 3,
                'lavazza-crema-aroma' => 4,
                'lavazza-rossa' => 3.5,
                'lavazza-oro' => 3,
                'lavazza-gusto' => 4.5,
                'lavazza-top-class' => 4,
                'lavazza-super-crema' => 3.5,
                'indonesia' => 4.5,
                'india-pb' => 4,
                'vietnam-pb' => 5,
                'java' => 4.5,
                'tanzania' => 4,
                'cameroon' => 4,
                'guatemala' => 3.5,
                'costa-rica' => 3,
                'kenya' => 3.5,
                'peru' => 2.5,
                'honduras' => 3,
                'rwanda' => 3,
                'mexico' => 2.5,
                'el-salvador' => 3,
                'sumatra' => 4,
                'nicaragua' => 3];
            $models = ['joker' => 'Lucaffè Pulcinella', 'intenso-blue' => 'Intenso Positano', 'intenso-yellow' => 'Intenso Capri', 'intenso-white' => 'Intenso Purissimo'];
            foreach (Entry::where('kind', 'products')->get() as $item) {
                $slug = $item->slug;
                if ($item->species || isset($profiles[$slug])) {
                    $item->grindable = true;
                }
                if (isset($profiles[$slug])) {
                    $item->intensity ??= $profiles[$slug];
                }
                if (is_file(public_path("media/retail-$slug.webp")) && preg_match('~^/media/(?:sweet-|italy-)?\d+\.webp$~', $item->gallery[0]['src'] ?? '')) {
                    $item->gallery = $this->gallery($item->name, "retail-$slug");
                    if (isset($models[$slug])) {
                        $item->meta = $models[$slug];
                        $item->body = '<p>'.e($item->name).' · '.$item->meta.'</p>';
                    }
                }
                if ($item->isDirty()) {
                    $item->save();
                }
            }
            $mixes = $this->add('mixes', 'میکس قهوه‌های ویژه طاق', 'mix-3', 'شش ترکیب طاق، از روبوستای خالص تا عربیکای خالص، با امکان انتخاب آسیاب.');
            foreach ([
                [0, '۱۰۰٪ روبوستا', 5],
                [20, '۸۰٪ روبوستا', 4.5],
                [30, '۷۰٪ روبوستا', 4],
                [50, '۵۰٪ عربیکا', 3.5],
                [80, '۸۰٪ عربیکا', 3],
                [100, '۱۰۰٪ عربیکا', 2.5],
            ] as $i => [$arabica,$label,$intensity]) {
                $this->add("taaq-a$arabica", "میکس طاق · $label", "mix-$i", 'دانه قهوه طاق با امکان سفارش به‌صورت دانه کامل یا آسیاب‌شده.', $mixes->id, compact('arabica', 'intensity') + ['unit' => 'weight', 'grindable' => true]);
            }
            $powders = $this->add('powders', 'پودریجات', 'powder-1', 'پودرهای نوشیدنی با انتخاب وزن از ۱۰۰ گرم تا ۳ کیلوگرم.');
            foreach (['چای کرک', 'چای ماسالا', 'هات چاکلت', 'شیر پسته زعفرانی', 'نسکافه گلد'] as $i => $name) {
                $slug = ['karak', 'masala', 'hot-chocolate', 'saffron-pistachio', 'nescafe-gold'][$i];
                $this->add("powder-$slug", "پودر $name", "powder-$i", "پودر $name با فروش وزنی از ۱۰۰ گرم تا ۳ کیلوگرم.", $powders->id, ['unit' => 'weight', 'powder' => true]);
            }
            foreach ([
                'nescafe-classic' => ['نسکافه کلاسیک نستله', 'Nestlé Nescafé Classic'],
                'nescafe-gold' => ['نسکافه گلد نستله', 'Nestlé Nescafé Gold'],
                'jacobs-kronung' => ['قهوه فوری جاکوبز کرونونگ', 'Jacobs Krönung'],
                'jacobs-gold' => ['قهوه فوری جاکوبز گلد', 'Jacobs Gold'],
                'jif-creamy' => ['کره بادام‌زمینی جیف قرمز', 'Jif Creamy · نرم و یکدست'],
                'jif-crunchy' => ['کره بادام‌زمینی جیف آبی', 'Jif Extra Crunchy · تکه‌دار'],
            ] as $slug => [$name,$meta]) {
                $this->add($slug, $name, "retail-$slug", $meta, $foreign->id);
            }
        });
    }
}
