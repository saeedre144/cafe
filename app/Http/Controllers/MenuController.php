<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MenuController extends Controller
{
    public static function slug($name, $except = 0)
    {
        $base = trim(preg_replace('/[^\pL\pN]+/u', '-', mb_strtolower($name)), '-') ?: 'product';
        $slug = $base;
        for ($i = 2; DB::table('products')->where('id', '!=', $except)->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public function data()
    {
        $items = DB::table('products')->orderBy('id')->get()->map(function ($p) {
            $p->images = json_decode($p->images);

            return $p;
        });

        return ['brand' => DB::table('branding')->first(), 'categories' => DB::table('categories')->orderBy('last')->orderBy('id')->get(), 'products' => $items];
    }

    public function login(Request $r)
    {
        $fields = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($fields + ['admin' => 1])) {
            throw ValidationException::withMessages(['email' => 'ایمیل یا رمز عبور اشتباه است.']);
        }
        $r->session()->regenerate();

        return ['ok' => true];
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return ['ok' => true];
    }

    private function upload($file, $size = 1200)
    {
        $im = imagecreatefromstring(file_get_contents($file->path()));
        if (! $im) {
            abort(422, 'تصویر نامعتبر است');
        }
        if (imagesx($im) > $size || imagesy($im) > $size) {
            $im = imagescale($im, max(1, (int) (imagesx($im) * $size / max(imagesx($im), imagesy($im)))));
        }
        imagesavealpha($im, true);
        $path = '/media/'.Str::uuid().'.webp';
        if (! imagewebp($im, public_path($path), 86)) {
            abort(500);
        }

        return $path;
    }

    private function clean($paths)
    {
        foreach ($paths as $path) {
            if ($path && preg_match('~^/media/[a-f0-9-]{36}\.webp$~D', $path)) {
                File::delete(public_path($path));
            }
        }
    }

    const IMAGE = 'image|mimes:png,jpg,jpeg,webp|max:4096|dimensions:max_width=5000,max_height=5000';

    public function branding(Request $r)
    {
        $d = $r->validate(['fa' => 'required|string|max:60', 'en' => 'required|string|max:60', 'logo' => self::IMAGE, 'favicon' => self::IMAGE]);
        $old = DB::table('branding')->first();
        $trash = [];
        foreach (['logo', 'favicon'] as $key) {
            if ($r->hasFile($key) || $r->boolean('remove_'.$key)) {
                $d[$key] = $r->hasFile($key) ? $this->upload($r->file($key), 512) : null;
                $trash[] = $old->$key;
            }
        }
        DB::table('branding')->where('id', $old->id)->update($d);
        $this->clean($trash);

        return ['ok' => true];
    }

    public function category(Request $r, int $id = 0)
    {
        $d = $r->validate(['name' => ['required', 'string', 'max:70', Rule::unique('categories')->ignore($id)], 'icon' => 'required|in:coffee,cold,leaf,tea,shake,cake,ice,more,bean,fruit,cookie,juice']);
        if ($id) {
            DB::table('categories')->where('id', $id)->update($d);
        } else {
            DB::table('categories')->insert($d);
        }

        return ['ok' => true];
    }

    public function product(Request $r, int $id = 0)
    {
        $d = $r->validate(['category_id' => 'required|integer|exists:categories,id', 'name' => 'required|string|max:120', 'slug' => 'nullable|string|max:160', 'description' => 'nullable|string|max:3000', 'price' => 'nullable|integer|min:0|max:10000000', 'discount' => 'required|integer|min:0|max:100', 'gallery' => 'sometimes|array|max:8', 'gallery.*' => 'required|string|distinct', 'photos' => 'sometimes|array|max:8', 'photos.*' => self::IMAGE]);
        $old = $id ? DB::table('products')->find($id) : null;
        abort_if($id && ! $old, 404);
        $before = json_decode($old->images ?? '[]');
        $images = [];
        foreach ($d['gallery'] ?? [] as $key) {
            if (in_array($key, $before, true)) {
                $images[] = $key;
            } elseif (preg_match('/^f[0-7]$/D', $key) && $r->hasFile("photos.$key")) {
                $images[] = $this->upload($r->file("photos.$key"));
            } else {
                abort(422, 'تصویر نامعتبر است');
            }
        }
        unset($d['photos'],$d['gallery']);
        $d['images'] = json_encode($images);
        $d['slug'] = self::slug(($d['slug'] ?? null) ?: $d['name'], $id);
        if ($id) {
            DB::table('products')->where('id', $id)->update($d);
        } else {
            DB::table('products')->insert($d);
        }
        $this->clean(array_diff($before, $images));

        return ['ok' => true, 'slug' => $d['slug']];
    }

    public function remove(string $table, int $id)
    {
        $row = DB::table($table)->find($id);
        abort_unless($row, 404);
        if ($table === 'categories' && DB::table('products')->where('category_id', $id)->exists()) {
            abort(422, 'ابتدا محصولات این دسته را منتقل یا حذف کنید.');
        }
        DB::table($table)->delete($id);
        if ($table === 'products') {
            $this->clean(json_decode($row->images));
        }

        return ['ok' => true];
    }

    public function captcha(Request $r)
    {
        $im = imagecreatetruecolor(165, 56);
        imagefill($im, 0, 0, 0xF8F3E7);
        for ($i = 0; $i < 180; $i++) {
            imagesetpixel($im, random_int(0, 164), random_int(0, 55), 0xC0BEAA);
        }
        $answer = '';
        $letters = 'ABCDEFGHJKMNPQRSTUVWXYZ';
        for ($i = 0; $i < 4; $i++) {
            $letter = $letters[random_int(0, strlen($letters) - 1)];
            $answer .= $letter;
            $ch = imagecreate(12, 18);
            imagecolortransparent($ch, imagecolorallocate($ch, 248, 243, 231));
            imagestring($ch, 5, 1, 1, $letter, imagecolorallocate($ch, 18, 65, 56));
            $ch = imagerotate(imagescale($ch, 31), random_int(-15, 15), 0xF8F3E7);
            imagecopy($im, $ch, 5 + 38 * $i, random_int(0, 5), 0, 0, imagesx($ch), imagesy($ch));
        }
        for ($i = 0; $i < 4; $i++) {
            imageline($im, 0, random_int(0, 55), 164, random_int(0, 55), 0xB78362);
        }
        $r->session()->put('challenge', [$answer, time()]);
        ob_start();
        imagepng($im);

        return response(ob_get_clean(), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-store']);
    }

    public function contact(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:200', 'phone' => ['required', 'regex:/^\+?[0-9]{8,15}$/'], 'message' => 'required|string|max:3000', 'captcha' => 'required|string|size:4']);
        [$code,$time] = $r->session()->pull('challenge', ['', 0]);
        if (time() - $time > 300 || ! hash_equals($code,strtoupper($d['captcha']))) {
            abort(422,'کد امنیتی اشتباه است یا منقضی شده است.');
        }
        unset($d['captcha']);
        DB::table('feedback')->insert($d + ['created_at' => now(), 'updated_at' => now()]);

        return ['ok' => true];
    }
}
