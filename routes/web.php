<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CatalogController as Catalog;
use App\Http\Controllers\CategoryOrderController;
use App\Http\Controllers\OrderController as Orders;
use App\Models\Entry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

Route::get('/sales-status', fn () => response()->json(['paused' => Entry::paused()])->header('Cache-Control', 'no-store'));
Route::get('/session', fn () => response()->json(['token' => csrf_token(), 'admin' => Gate::allows('admin')])->header('Cache-Control', 'no-store'));
Route::get('/captcha', [AccessController::class, 'captcha'])->middleware('throttle:30,1');
Route::post('/login', [AccessController::class, 'login'])->middleware('throttle:6,1');
Route::post('/comments', [Catalog::class, 'comment'])->middleware('throttle:8,1');
Route::post('/orders', [Orders::class, 'order'])->middleware('throttle:10,1');
Route::get('/campaigns', fn () => response()->json(CampaignController::current())->header('Cache-Control', 'no-store'));
Route::prefix('manage')->middleware('can:admin')->group(function () {
    Route::post('/campaigns/{id?}', [CampaignController::class, 'save'])->whereNumber('id');
    Route::delete('/campaigns/{id}', [CampaignController::class, 'delete'])->whereNumber('id');
    Route::get('/', [Catalog::class, 'admin']);
    Route::post('/category-order', CategoryOrderController::class);
    Route::post('/settings', function (Request $request) {
        $request->validate(['inquiry' => 'required|boolean']);
        DB::table('sales_settings')->where('id', 1)->update(['inquiry' => $request->boolean('inquiry')]);

        return ['paused' => Entry::paused()];
    });
    Route::post('/logout', [AccessController::class, 'logout']);
    Route::post('/media', [Catalog::class, 'upload']);
    Route::delete('/media/{id}', [Catalog::class, 'removeMedia']);
    Route::post('/comments/{id}', [Catalog::class, 'moderate']);
    Route::post('/orders/{id}', [Orders::class, 'update']);
    Route::post('/{kind}/{id?}', [Catalog::class, 'save'])->whereIn('kind', ['products', 'categories', 'blog', 'banners'])->whereNumber('id');
    Route::delete('/entry/{entry}', [Catalog::class, 'delete']);
});
Route::get('/sitemap.xml', function () {
    $sitemap = Sitemap::create();
    foreach (['', 'products', 'blog', 'blend', 'about', 'contact'] as $path) {
        $sitemap->add(Url::create(url($path)));
    }

    foreach (Entry::visible()->whereIn('kind', ['products', 'categories', 'blog']) as $entry) {
        $tag = Url::create(url($entry->kind.'/'.rawurlencode($entry->slug)));
        if ($entry->updated_at) {
            $tag->setLastModificationDate($entry->updated_at);
        }
        foreach ($entry->gallery ?? [] as $media) {
            if ($media['type'] === 'image') {
                $tag->addImage(url($media['src']));
            }
        }
        $sitemap->add($tag);
    }

    return $sitemap;
})->name('sitemap');

Route::get('/robots.txt', function () {
    return response("User-agent: *\nDisallow:\nSitemap: ".route('sitemap')."\n")
        ->header('Content-Type', 'text/plain; charset=UTF-8');
});
Route::get('/{page?}', function ($page = '') {
    [$section,$slug] = array_pad(explode('/', $page), 2, null);
    $items = $section === 'admin' ? collect() : Entry::visible();
    $entry = null;
    if ($slug && in_array($section, ['categories', 'products', 'blog'])) {
        $entry = $items->where('kind', $section)->firstWhere('slug', $slug);
        abort_unless($entry, 404);
    }
    $title = $entry?->name ?? (['products' => 'محصولات', 'blog' => 'مجله طاق', 'blend' => 'میکس قهوه خودتو بساز! | ترکیب اختصاصی عربیکا و روبوستا', 'contact' => 'تماس با ما', 'about' => 'درباره ما', 'admin' => 'مدیریت', 'cart' => 'سبد خرید'][$section] ?? 'فروشگاه قهوه طاق');
    $comments = $entry ? DB::table('comments')->where(['entry_id' => $entry->id, 'approved' => true])->latest('id')->get(['name', 'text', 'reply', 'created_at']) : [];
    $paused = Entry::paused();
    foreach ($items->where('kind', 'products') as $product) {
        if ($paused || $product->inquiry || ! $product->price) {
            $product->inquiry = true;
            $product->price = null;
            $product->discount = 0;
        }
    }
    if ($entry && $section === 'blog') {
        $outline = [];
        $entry->body = preg_replace_callback('~<h2>(.*?)</h2>~su', function ($m) use (&$outline) {
            $id = 'part-'.(count($outline) + 1);
            $outline[] = ['id' => $id, 'label' => html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')];

            return '<h2 id="'.$id.'">'.$m[1].'</h2>';
        }, $entry->body ?? '');
        $entry->outline = $outline;
    }
    $defaultId = DB::table('sales_settings')->whereId(1)->value('home_category_id');
    $homeCategory = $items->where('kind', 'categories')->firstWhere('id', $defaultId)?->id;
    foreach ($items as $item) {
        $item->url = route('page', ['page' => $item->kind.'/'.rawurlencode($item->slug)], false);
    }
    $state = ['homeCategory' => $homeCategory, 'paused' => $paused, 'today' => now('Asia/Tehran')->toDateString(), 'items' => $items->map(fn ($x) => $x->id === $entry?->id || $x->kind === 'categories' ? $x : $x->makeHidden(['body', 'created_at', 'updated_at', 'author', 'seo_title', 'published_at'])), 'current' => $entry?->id, 'comments' => $comments, 'menu' => in_array(parse_url(config('app.menu_url'), PHP_URL_HOST), ['localhost', '127.0.0.1'], true) && ! in_array(request()->getHost(), ['localhost', '127.0.0.1'], true) ? 'https://menu.taaqcafe.ir' : config('app.menu_url')];

    return view('welcome', compact('title', 'state', 'entry', 'items', 'section'));
})->where('page', 'products|blog|(?:categories|products|blog)/[^/]+|blend|about|contact|cart|admin(?:/.*)?')->name('page');
