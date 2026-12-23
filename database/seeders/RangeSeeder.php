<?php

namespace Database\Seeders;

use App\Models\Entry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RangeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $add = function ($name, $slug, $pic, $category = null, $meta = null, $intensity = null) {
                $kind = $category ? 'products' : 'categories';
                if (Entry::where(compact('kind', 'slug'))->exists()) {
                    return;
                }
                $src = '/media/'.$pic.'.webp';
                DB::table('media')->insertOrIgnore(['src' => $src, 'type' => 'image', 'alt' => $name]);
                $species = in_array($category, ['arabica', 'robusta']) ? $category : null;
                $parent_id = $category ? Entry::where('kind', 'categories')->where('slug', $category)->firstOrFail()->id : null;
                $body = $species ? '<p>دانه قهوه فله با فروش وزنی. برای اطلاع از تاریخ رست، قیمت روز و وزن‌های قابل سفارش با کارشناس فروش طاق تماس بگیرید.</p>' : '<p>'.e($name).' — '.e($meta).'</p>';
                Entry::create(compact('kind', 'name', 'slug', 'parent_id', 'species', 'body', 'meta', 'intensity') + ['unit' => $species ? 'weight' : 'piece', 'inquiry' => (bool) $category, 'gallery' => [['src' => $src, 'alt' => $name, 'type' => 'image']]]);
            };
            $add('قهوه‌های برند (ایتالیایی)', 'italian-coffee', 'italy-0', null, 'قهوه‌های بسته‌بندی و اسپرسو از برندهای منتخب');
            $sweets = [
                ['توییکس دو تکه', 'twix', 'Twix · بیسکویت و کارامل'], ['شکلات مرسی', 'merci', 'Merci · جعبه شکلات ترکیبی'], ['شکلات مارس', 'mars', 'Mars · نوقا و کارامل'], ['ام‌اندامز بادام‌زمینی', 'm-and-ms', 'M&M’s Peanut'], ['اسمارتیز نستله', 'smarties', 'Nestlé Smarties'], ['میلکا شیری', 'milka', 'Milka Alpine Milk'], ['شکلات توبلرون', 'toblerone', 'Toblerone · عسل و بادام'], ['شکلات دبی اولکر', 'ulker-dubai', 'Ülker Dubai · پسته و کادایف'], ['کیندر جوی پسرانه', 'kinder-joy-boys', 'Kinder Joy Boys'], ['کیندر جوی دخترانه', 'kinder-joy-girls', 'Kinder Joy Girls'], ['کیت کت کوچک', 'kitkat-mini', 'KitKat · دو انگشتی'], ['کیت کت بزرگ', 'kitkat-large', 'KitKat · چهار انگشتی'], ['اسنیکرز', 'snickers', 'Snickers · بادام‌زمینی و کارامل'], ['فررو روشر', 'ferrero-rocher', 'Ferrero Rocher · فندقی'], ['شکلات بونتی', 'bounty', 'Bounty · نارگیلی'], ['کیندر بوئنو', 'kinder-bueno', 'Kinder Bueno · ویفر فندقی']];
            foreach ($sweets as $i => [$name,$slug,$meta]) {
                $add($name, $slug, "sweet-$i", 'chocolate', $meta);
            }
            $brands = [
                ['آمیکو آبی', 'amico-blue', 'Amico Blue'], ['آمیکو مشکی', 'amico-black', 'Amico Black'], ['ایلی کلاسیکو', 'illy-classico', 'illy Classico'], ['ایلی اینتنسو', 'illy-intenso', 'illy Intenso'], ['جوکر اسپرسو', 'joker', 'Joker Caffè'], ['کاراکاس قرمز', 'caracas', 'Caracas'], ['پلینی کرموزو', 'pellini-cremoso', 'Pellini Espresso Bar'], ['اینتنسو آبی', 'intenso-blue', 'Intenso Espresso'], ['اینتنسو زرد', 'intenso-yellow', 'Intenso Classico'], ['اینتنسو سفید', 'intenso-white', 'Intenso Italiano'], ['لاوازا کرما ا آروما', 'lavazza-crema-aroma', 'Lavazza Crema e Aroma'], ['لاوازا کوالیتا روسا', 'lavazza-rossa', 'Lavazza Qualità Rossa'], ['لاوازا کوالیتا اورو', 'lavazza-oro', 'Lavazza Qualità Oro'], ['لاوازا کرما گوستو', 'lavazza-gusto', 'Lavazza Crema e Gusto'], ['لاوازا تاپ کلاس', 'lavazza-top-class', 'Lavazza Top Class'], ['لاوازا سوپر کرما', 'lavazza-super-crema', 'Lavazza Super Crema']];
            foreach ($brands as $i => [$name,$slug,$meta]) {
                $add('قهوه '.$name, $slug, "italy-$i", 'italian-coffee', $meta);
            }
            $origin = [
                ['اندونزی', 'indonesia'], ['هند پی‌بی (PB)', 'india-pb'], ['ویتنام پی‌بی (PB)', 'vietnam-pb'], ['جاوه اندونزی', 'java'], ['تانزانیا', 'tanzania'], ['کامرون', 'cameroon'], ['گواتمالا', 'guatemala'], ['کاستاریکا', 'costa-rica'], ['کنیا', 'kenya'], ['پرو', 'peru'], ['هندوراس', 'honduras'], ['رواندا', 'rwanda'], ['مکزیک', 'mexico'], ['السالوادور', 'el-salvador'], ['سوماترا اندونزی', 'sumatra'], ['نیکاراگوئه', 'nicaragua']];
            foreach ($origin as $i => [$name,$slug]) {
                $add('قهوه '.($i < 6 ? 'روبوستا ' : 'عربیکا ').$name, $slug, "origin-$i", $i < 6 ? 'robusta' : 'arabica');
            }
        });
    }
}
