<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function admin()
    {
        return response()->json(['homeCategory' => DB::table('sales_settings')->whereId(1)->value('home_category_id'), 'campaigns' => DB::table('campaigns')->latest('id')->get(), 'paused' => Entry::paused(), 'items' => Entry::orderBy('priority')->orderBy('id')->get(), 'media' => DB::table('media')->latest('id')->get(),
            'comments' => DB::table('comments')->latest('id')->get(), 'orders' => DB::table('orders')->latest('id')->get()->map(function ($o) {
                $o->lines = json_decode($o->lines);

                return $o;
            })])->header('Cache-Control', 'no-store');
    }

    public function upload(Request $r)
    {
        $r->validate(['file' => 'required|file|mimetypes:image/jpeg,image/png,image/webp,video/mp4,video/webm|max:32768']);
        $f = $r->file('file');
        $mime = $f->getMimeType();
        $type = str_starts_with($mime, 'image/') ? 'image' : 'video';
        $path = '/media/'.Str::uuid();
        if ($type === 'image') {
            [$w,$h] = getimagesize($f->path()) ?: [0, 0];
            abort_if(! $w || ! $h || $w * $h > 18000000 || $f->getSize() > 8388608, 422, 'تصویر تا ۸ مگابایت و ۱۸ مگاپیکسل مجاز است.');
            $im = imagecreatefromstring(file_get_contents($f->path()));
            abort_unless($im, 422);
            if (max($w, $h) > 1800) {
                $im = imagescale($im, max(1, round(1800 * $w / max($w, $h))));
            }
            imagesavealpha($im, true);
            $src = $path.'.webp';
            abort_unless(imagewebp($im, public_path($src), 83), 500);
        } else {
            $src = $path.($mime === 'video/mp4' ? '.mp4' : '.webm');
            $f->move(public_path('media'), basename($src));
        }
        $alt = mb_substr(pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME), 0, 150);
        $data = compact('src', 'type', 'alt');
        $data['id'] = DB::table('media')->insertGetId($data);

        return $data;
    }

    public function removeMedia(int $id)
    {
        $src = DB::table('media')->whereId($id)->value('src');
        abort_unless($src, 404);
        abort_if(Entry::all()->contains(fn ($e) => in_array($src, array_column($e->gallery, 'src')) || str_contains($e->body ?? '', $src)), 422, 'این فایل هنوز در سایت استفاده می‌شود.');
        DB::table('media')->delete($id);
        if (preg_match('~^/media/[a-f0-9-]{36}\.(webp|mp4|webm)$~', $src)) {
            unlink(public_path($src));
        }

        return ['ok' => true];
    }

    private function safeUrl($url)
    {
        return is_string($url) && preg_match('~^(?:/(?!/)|https?://|#)[^\s\\\\]*$~iuD', $url);
    }

    private function portableUrl(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST);
        $internalHosts = [request()->getHost(), parse_url(config('app.url'), PHP_URL_HOST), 'localhost', '127.0.0.1', 'taaqcafe.ir', 'www.taaqcafe.ir'];
        if ($host && in_array($host, $internalHosts, true)) {
            $relative = (parse_url($url, PHP_URL_PATH) ?: '/');
            $query = parse_url($url, PHP_URL_QUERY);
            $fragment = parse_url($url, PHP_URL_FRAGMENT);
            if ($query) {
                $relative .= '?'.$query;
            }
            if ($fragment) {
                $relative .= '#'.$fragment;
            }
            if ($this->safeUrl($relative)) {
                return $relative;
            }
        }

        return $url;
    }

    private function clean($html)
    {
        if (! $html) {
            return '';
        }
        $dom = new \DOMDocument;
        $dom->loadHTML('<html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $render = function ($node) use (&$render) {
            if ($node->nodeType === XML_TEXT_NODE) {
                return e($node->nodeValue);
            }
            $tag = $node->nodeName;
            $inner = '';
            foreach ($node->childNodes as $child) {
                $inner .= $render($child);
            }
            if (in_array($tag, ['p', 'h2', 'h3', 'h4', 'strong', 'em', 'u', 's', 'ol', 'ul', 'li', 'blockquote', 'code', 'pre', 'sub', 'sup'])) {
                return "<$tag>$inner</$tag>";
            }
            if ($tag === 'br') {
                return '<br>';
            }
            if ($tag === 'a' && $this->safeUrl($url = $node->getAttribute('href'))) {
                return '<a href="'.e($this->portableUrl($url)).'">'.$inner.'</a>';
            }
            if (in_array($tag, ['img', 'video'])) {
                $src = $node->getAttribute('src');
                $alt = e($node->getAttribute('alt'));
                if (preg_match('~^/media/[\w.-]+\.(webp|mp4|webm)$~D', $src)) {
                    return $tag === 'img' ? "<img src=\"$src\" alt=\"$alt\">" : "<video controls preload=\"metadata\" src=\"$src\"></video>";
                }
            }

            return $inner;
        };

        return $render($dom->getElementsByTagName('body')[0]);
    }

    public function save(Request $r, string $kind, int $id = 0)
    {
        $product = $kind === 'products';
        $banner = $kind === 'banners';
        $d = $r->validate(['name' => 'required|string|max:150', 'slug' => 'nullable|string|max:160', 'body' => 'nullable|string|max:150000', 'meta' => 'nullable|string|max:320', 'active' => 'required|boolean', 'parent_id' => ($product ? 'required' : 'nullable').'|integer', 'gallery' => ($banner ? 'required' : 'present').'|array|max:'.($product ? 16 : 1), 'gallery.*.src' => 'required|string|distinct|exists:media,src', 'gallery.*.alt' => 'nullable|string|max:220', 'priority' => 'required|integer|min:0|max:100000', 'link' => 'nullable|string|max:500'] + ($product ? ['inquiry' => 'sometimes|boolean', 'available' => 'sometimes|boolean', 'produced_on' => 'nullable|date_format:Y-m-d', 'expires_on' => 'nullable|date_format:Y-m-d', 'aroma' => 'nullable|string|max:120', 'grindable' => 'sometimes|boolean', 'powder' => 'sometimes|boolean', 'arabica' => 'nullable|integer|between:0,100', 'intensity' => 'nullable|numeric|min:0.5|max:5|multiple_of:0.5', 'price' => ($r->boolean('inquiry') ? 'nullable|integer|min:0' : 'required|integer|min:1').'|max:1000000000', 'discount' => 'required|integer|min:0|max:100', 'stock' => 'required|integer|min:0|max:100000000', 'unit' => 'required|in:weight,piece', 'species' => 'nullable|in:arabica,robusta'] : []));
        if ($kind === 'blog') {
            $d += $r->validate(['seo_title' => 'nullable|string|max:150', 'author' => 'nullable|string|max:100', 'topic' => 'nullable|string|max:80']);
        }
        if ($product) {
            $d['price'] ??= 0;
            $d['powder'] = $d['unit'] === 'weight' && $r->boolean('powder');
            if ($d['powder'] || $d['unit'] === 'piece') {
                $d['species'] = null;
            }
            $d['grindable'] = ! $d['powder'] && ($r->boolean('grindable') || ! empty($d['species']));
            if (! $d['grindable'] || ! empty($d['species'])) {
                $d['arabica'] = null;
            }
            if (! empty($d['produced_on']) && ! empty($d['expires_on'])) {
                abort_if($d['expires_on'] < $d['produced_on'], 422, 'انقضا باید بعد از تولید باشد.');
            }
        }
        if ($banner) {
            abort_unless($this->safeUrl($d['link'] ?? null), 422, 'لینک داخلی با / یا آدرس کامل وارد کنید.');
            $d['link'] = $this->portableUrl($d['link']);
        }
        if (! $product || $d['unit'] === 'piece') {
            $d['species'] = null;
        }
        if (! $product && $kind !== 'categories') {
            $d['parent_id'] = null;
        }
        $d['gallery'] = collect($d['gallery'])->map(function ($m) use ($product, $d) {
            $type = DB::table('media')->where('src', $m['src'])->value('type');
            abort_if(! $product && $type !== 'image', 422, 'تصویر انتخاب کنید.');

            return ['src' => $m['src'], 'type' => $type, 'alt' => ($m['alt'] ?? null) ?: $d['name']];
        })->all();
        $d['body'] = $this->clean($d['body'] ?? '');

        return DB::transaction(function () use ($id, $kind, $d, $r, $product) {
            $cats = Entry::where('kind', 'categories')->lockForUpdate()->get()->keyBy('id');
            $p = $d['parent_id'] ?? null;
            if ($product && ! in_array($cats->get($p)?->slug, ['arabica', 'robusta'], true)) {
                $d['aroma'] = null;
            }
            while ($p) {
                abort_if(! $cats->has($p) || $p == $id, 422, 'والد نامعتبر است یا چرخه ایجاد می‌کند.');
                $p = $cats[$p]->parent_id;
            }
            $entry = $id ? Entry::where('kind', $kind)->lockForUpdate()->findOrFail($id) : new Entry;
            if ($id && $product) {
                abort_if($entry->stock != $r->input('initialStock'), 409, 'موجودی تغییر کرده است. صفحه را تازه کنید.');
                abort_if($entry->unit !== $d['unit'] && $this->reserved($id), 422, 'واحد این محصول در سفارش باز استفاده شده است.');
            }
            if ($kind === 'blog' && $d['active'] && ! $entry->published_at) {
                $d['published_at'] = now();
            }
            $d['slug'] = Entry::slugFor($kind, ($d['slug'] ?? null) ?: $d['name'], $id);
            $entry->fill($d + compact('kind'))->save();
            if ($kind === 'categories' && ! $entry->active) {
                $default = DB::table('sales_settings')->whereId(1)->value('home_category_id');
                if ($default && ! Entry::visible()->contains('id', $default)) {
                    DB::table('sales_settings')->whereId(1)->update(['home_category_id' => null]);
                }
            }

            return $entry;
        });
    }

    private function reserved($id)
    {
        return DB::table('orders')->whereNotIn('status', ['cancelled', 'delivered'])->get()->contains(fn ($o) => in_array($id, array_column(json_decode($o->lines, true), 'id')));
    }

    public function delete(Entry $entry)
    {
        abort_if(Entry::where('parent_id', $entry->id)->exists() || $this->reserved($entry->id), 422, 'این مورد زیرمجموعه یا سفارش باز دارد.');
        $entry->delete();

        return ['ok' => true];
    }

    public function comment(Request $r)
    {
        $d = $r->validate(['entry_id' => 'required|integer', 'name' => 'required|string|max:100', 'email' => 'required|email|max:170', 'text' => 'required|string|max:3000', 'captcha' => 'required|string|size:4']);
        [$answer,$time] = $r->session()->pull('challenge', ['', 0]);
        abort_if(time() - $time > 300 || ! hash_equals($answer, strtoupper($d['captcha'])), 422, 'کد تصویر درست نیست یا منقضی شده است.');
        abort_unless(Entry::visible()->whereIn('kind', ['products', 'blog'])->find($d['entry_id']), 404);
        unset($d['captcha']);
        DB::table('comments')->insert($d + ['created_at' => now(), 'updated_at' => now()]);

        return ['ok' => true];
    }

    public function moderate(Request $r, int $id)
    {
        DB::table('comments')->whereId($id)->update($r->validate(['reply' => 'nullable|string|max:3000', 'approved' => 'required|boolean']) + ['updated_at' => now()]);

        return ['ok' => true];
    }
}
