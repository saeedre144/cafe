# فروشگاه قهوه طاق

پروژه Laravel و Vue با دیتابیس مستقل از منوی کافه. قیمت‌ها به تومان هستند. موجودی وزنی در پنل به کیلوگرم و در دیتابیس به گرم است. سفارش بدون درگاه ثبت می‌شود و کد پیگیری می‌گیرد. تا زمان تأیید مدیر، سفارش در انتظار می‌ماند. لغو موجودی را بازمی‌گرداند. تحویل و لغو نهایی هستند.

## اجرای محلی

MySQL را در XAMPP اجرا کنید. در پوشه store دستور زیر را اجرا کنید. برای منو در پوشه cafe همین دستور را با پورت 8000 اجرا کنید.

```sh
php artisan serve --host=127.0.0.1 --port=8001
```

برای اجرای فعلی نیازی به نصب مجدد نیست. برای نصب تازه، Composer و npm و PHP با GD، PDO MySQL و DOM لازم‌اند. فایل .env را از .env.example بسازید و دیتابیس، آدرس و کلید را تنظیم کنید. در نصب محلی APP_URL را http://127.0.0.1:8001 و MENU_URL را http://127.0.0.1:8000 بگذارید.

```sh
composer install
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan store:admin
```

برای نمونه‌سازی روی دیتابیس خالی، php artisan db:seed اختیاری است. قیمت و موجودی و عکس بسته‌ها و محتوای آزمایشی باید قبل از انتشار بازبینی شوند. مدیریت در /admin است. تصاویر، ویدیوها و دیتابیس را با هم پشتیبان‌گیری کنید. پوشه public/media باید برای PHP قابل نوشتن باشد. حد آپلود PHP و وب‌سرور برای ویدیو حداقل ۳۲ مگابایت و حد POST بزرگ‌تر از آن باشد.

## دامنه

فایل deploy/taaq.conf نمونه تنظیم Apache است. مسیر TaaqRoot را روی سرور تغییر دهید. وب‌ریشه taaqcafe.ir پوشه store/public و وب‌ریشه menu.taaqcafe.ir پوشه cafe/public است. گواهی HTTPS و رکوردهای DNS هر دو میزبان را روی هاست تنظیم کنید. در فروشگاه APP_URL=https://taaqcafe.ir و MENU_URL=https://menu.taaqcafe.ir و در منو APP_URL=https://menu.taaqcafe.ir قرار می‌گیرد. برای هر پروژه از کلید، دیتابیس و کوکی مستقل، APP_ENV=production و APP_DEBUG=false استفاده کنید. در سرور واقعی پس از راه‌اندازی HTTPS مقدار SESSION_SECURE_COOKIE=true باشد. پس از تغییر محیط php artisan config:clear اجرا شود.

## آزمون‌ها

php artisan test از SQLite حافظه‌ای استفاده می‌کند. پس از build و اجرای سرور، node tests/offline.mjs کش صفحه‌های عمومی را با قطع شبکه شبیه‌سازی می‌کند. پنل، کپچا، سبد و ثبت سفارش به سرور نیاز دارند.

