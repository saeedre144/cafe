<?php

use App\Http\Controllers\MenuController as Menu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

Route::get('/menu.json', [Menu::class, 'data']);
Route::get('/session', fn () => response()->json(['token' => csrf_token(), 'admin' => Gate::allows('admin')])->header('Cache-Control', 'no-store'));
Route::get('/captcha', [Menu::class, 'captcha'])->middleware('throttle:30,1');
Route::post('/feedback', [Menu::class, 'contact'])->middleware('throttle:8,1');
Route::post('/login', [Menu::class, 'login'])->middleware('throttle:5,1');
Route::middleware('can:admin')->prefix('manage')->group(function () {
    Route::post('logout', [Menu::class, 'logout']);
    Route::post('brand', [Menu::class, 'branding']);
    Route::post('products/{id?}', [Menu::class, 'product'])->whereNumber('id');
    Route::post('categories/{id?}', [Menu::class, 'category'])->whereNumber('id');
    Route::delete('{table}/{id}', [Menu::class, 'remove'])->whereIn('table', ['products', 'categories'])->whereNumber('id');
    Route::get('feedback', fn () => response()->json(DB::table('feedback')->orderByDesc('id')->get())->header('Cache-Control', 'no-store'));
});
Route::get('/manifest.webmanifest', function () {
    $b = DB::table('branding')->first();

    return response()->json(['name' => 'کافه '.$b->fa, 'short_name' => $b->en, 'lang' => 'fa', 'dir' => 'rtl', 'start_url' => '/', 'display' => 'standalone', 'theme_color' => '#103f37', 'background_color' => '#faf8f3', 'icons' => array_map(fn ($n) => ['src' => "/media/icon-$n.png", 'sizes' => "{$n}x{$n}", 'type' => 'image/png'], [192, 512])])->header('Content-Type', 'application/manifest+json');
});
Route::get('/{page?}', function () {
    return view('welcome', ['brand' => DB::table('branding')->first()]);
})->where('page','about|contact|admin(?:/.*)?|home');
