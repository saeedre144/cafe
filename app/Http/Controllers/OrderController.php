<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function order(Request $r)
    {
        $d = $r->validate(['key' => 'required|uuid', 'name' => 'required|string|max:100', 'phone' => 'required|regex:/^09[0-9]{9}$/', 'email' => 'required|email|max:200', 'province' => 'required|string|max:90', 'city' => 'required|string|max:90', 'address' => 'required|string|min:8|max:500', 'postal' => 'required|digits:10', 'note' => 'nullable|string|max:500', 'total' => 'required|integer|min:0', 'lines' => 'required|array|min:1|max:60', 'lines.*.id' => 'required|integer', 'lines.*.qty' => 'required|integer|min:1|max:100000', 'lines.*.grind' => 'nullable|in:whole,home,moka', 'lines.*.blend' => 'nullable|uuid']);

        return DB::transaction(function () use ($d) {
            abort_if(Entry::paused(true), 409, 'فروش اینترنتی متوقف شده است. برای استعلام با ۰۹۳۰۱۲۸۲۳۶۳ تماس بگیرید.');
            $products = Entry::where('kind', 'products')->whereIn('id', array_column($d['lines'], 'id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($old = DB::table('orders')->where('key', $d['key'])->first()) {
                return ['code' => $old->code];
            }
            $visible = Entry::visible()->pluck('id');
            $total = 0;
            $lines = [];
            $grinds = [];
            foreach ($d['lines'] as $line) {
                $p = $products->get($line['id']);
                $qty = (int) $line['qty'];
                $blend = $line['blend'] ?? null;
                abort_unless($p && $p->canSell() && ! $p->inquiry && $p->price > 0 && $visible->contains($p->id) && $p->stock >= $qty, 422, 'محصول ناموجود است یا موجودی کافی نیست.');
                $grind = $line['grind'] ?? ($p->grindable ? 'whole' : null);
                abort_if(! $p->grindable && $grind !== null, 422, 'آسیاب برای این محصول ممکن نیست.');
                if ($blend) {
                    $grinds[$blend] ??= $grind;
                    abort_unless($p->grindable && $grinds[$blend] === $grind, 422, 'نوع آسیاب یک ترکیب باید یکسان باشد.');
                    abort_unless($p->species && $p->unit === 'weight' && $qty >= 100 && $qty <= 3000 && $qty % 100 === 0, 422, 'وزن ترکیب نامعتبر است.');
                } elseif ($p->unit === 'weight') {
                    abort_unless($p->powder ? ($qty === 250 || ($qty <= 3000 && $qty % 100 === 0)) : in_array($qty, [100, 250, 500, 1000, 1500, 2000, 3000]), 422, 'وزن را دوباره انتخاب کنید.');
                }
                $amount = (int) round($qty * $p->price * (100 - $p->discount) / ($p->unit === 'weight' ? 100000 : 100));
                $total += $amount;
                $lines[] = compact('qty', 'amount', 'blend', 'grind') + $p->only('id', 'name', 'unit', 'price', 'discount', 'species');
                $p->stock -= $qty;
                $p->save();
            }
            $campaign = CampaignController::current()->first(fn ($c) => $c->minimum <= $total);
            if ($campaign) {
                $d['campaign'] = $campaign->name;
                $d['percent'] = $campaign->percent;
                $d['saving'] = (int) round($total * $campaign->percent / 100);
                $total -= $d['saving'];
            }
            abort_if($total != $d['total'], 409, 'قیمت‌ها تغییر کرده‌اند. صفحه را تازه کنید.');
            $code = 'TQ-'.strtoupper(Str::random(10));
            $d['lines'] = json_encode($lines, JSON_UNESCAPED_UNICODE);
            DB::table('orders')->insert($d + compact('code') + ['created_at' => now(), 'updated_at' => now()]);

            return compact('code', 'total');
        }, 3);
    }

    public function update(Request $r, int $id)
    {
        $d = $r->validate(['status' => 'required|in:pending,confirmed,packing,sent,delivered,cancelled', 'tracking' => 'nullable|string|max:160']);

        return DB::transaction(function () use ($d, $id) {
            $o = DB::table('orders')->whereId($id)->lockForUpdate()->first();
            abort_unless($o, 404);
            abort_if(in_array($o->status, ['cancelled', 'delivered']) && $d['status'] !== $o->status, 422, 'سفارش بسته شده است.');
            if ($d['status'] === 'cancelled' && $o->status !== 'cancelled') {
                foreach (json_decode($o->lines) as $line) {
                    Entry::findOrFail($line->id)->increment('stock', $line->qty);
                }
            }
            DB::table('orders')->whereId($id)->update($d + ['updated_at' => now()]);

            return ['ok' => true];
        }, 3);
    }
}
