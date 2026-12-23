<?php

namespace Database\Seeders;

use App\Models\Entry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            if (Entry::exists()) {
                return;
            }
            $add = function ($kind, $name, $slug, $pic, $parent_id = null, $extra = []) {
                $src = "/media/$pic.webp";
                DB::table('media')->insertOrIgnore(['src' => $src, 'alt' => $name, 'type' => 'image']);

                return Entry::create(compact('kind', 'name', 'slug', 'parent_id') + $extra + ['gallery' => [['src' => $src, 'alt' => $name, 'type' => 'image']]])->id;
            };
            $coffee = $add('categories', 'دانه قهوه', 'coffee', 0, null, ['body' => '<p>دانه‌های تک‌خاستگاه طاق برای انتخاب و ترکیب دلخواه شما.</p>']);
            $a = $add('categories', 'عربیکا', 'arabica', 1, $coffee);
            $r = $add('categories', 'روبوستا', 'robusta', 3, $coffee);
            $choc = $add('categories', 'شکلات و خوراکی', 'chocolate', 6);
            $tool = $add('categories', 'ابزار دم‌آوری', 'equipment', 7);
            $notes = json_decode(file_get_contents(__DIR__.'/coffee-notes.json'), true, 512, JSON_THROW_ON_ERROR);
            foreach ([['کلمبیا', 'colombia', 1850000], ['برزیل', 'brazil', 1580000], ['اتیوپی', 'ethiopia', 1960000], ['هند', 'india', 1280000], ['ویتنام', 'vietnam', 1190000], ['اوگاندا', 'uganda', 1380000]] as $i => [$place,$slug,$price]) {
                $flavor = $notes[$slug]['aroma'];
                $name = 'قهوه '.($i < 3 ? 'عربیکا ' : 'روبوستا ').$place;
                $add('products', $name, $slug, $i, $i < 3 ? $a : $r, ['unit' => 'weight', 'stock' => 25000, 'species' => $i < 3 ? 'arabica' : 'robusta', 'price' => $price, 'discount' => [10, 0, 0, 15, 0, 0][$i], 'meta' => $flavor, 'aroma' => $flavor, 'intensity' => [3.5, 3, 2.5, 4, 4.5, 4][$i], 'body' => '<p>وزن دلخواهتان را انتخاب کنید یا در <a href="/blend">ترکیب‌ساز طاق</a> آن را با دانه‌های دیگر ترکیب کنید.</p>']);
            }
            $add('products', 'نوتلا ۶۵۰ گرمی', 'nutella-650', 6, $choc, ['price' => 2000000, 'stock' => 12, 'body' => '<p>کرم کاکائویی فندقی در بسته‌بندی ۶۵۰ گرمی.</p>']);
            $add('products', 'موکاپات سه کاپ', 'moka-pot', 7, $tool, ['price' => 950000, 'stock' => 8, 'body' => '<p>موکاپات روگازی سه کاپ برای تهیه قهوه در خانه.</p>']);
            $add('banners', 'میکس قهوه خودتو بساز!', 'blend', 'blend', null, ['link' => '/blend', 'meta' => 'دانه‌ها رو انتخاب کن و نسبت عربیکا و روبوستا رو خودت تعیین کن.']);
            $add('blog', 'چطور اولین ترکیب قهوه‌مان را بسازیم؟', 'first-blend', 8, null, ['meta' => 'یک تمرین ساده برای پیدا کردن نسبت دلخواه عربیکا و روبوستا', 'body' => '<p>با ۳۰۰ گرم <a href="/products/brazil">عربیکای برزیل</a> و ۱۰۰ گرم <a href="/products/india">روبوستای هند</a> شروع کنید. سهم عربیکا در این ترکیب ۷۵ درصد است.</p><h2>هر بار یک چیز را تغییر دهید</h2><p>دفعه بعد سهم دو دانه را برابر کنید و درجه آسیاب، مقدار آب و زمان دم‌آوری را ثابت نگه دارید. عطر، تلخی و حس دهانی هر دو فنجان را یادداشت کنید.</p><p><a href="/blend">ترکیب خود را بسازید</a></p>']);
        });
        $this->call(RangeSeeder::class);
        $this->call(ShopSeeder::class);
        $this->call(JournalSeeder::class);
        $this->call(StoreUpdateSeeder::class);
    }
}
