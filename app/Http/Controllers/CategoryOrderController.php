<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryOrderController extends Controller
{
    public function __invoke(Request $request)
    {
        $d = $request->validate(['ids' => 'present|array|list', 'ids.*' => 'integer|distinct|min:1', 'default' => 'present|nullable|integer']);

        return DB::transaction(function () use ($d) {
            $categories = Entry::whereKind('categories')->orderBy('id')->lockForUpdate()->get();
            $ids = array_map('intval', $d['ids']);
            abort_unless($categories->pluck('id')->sort()->values()->all() === collect($ids)->sort()->values()->all(), 409, 'دسته‌ها تغییر کرده‌اند. صفحه را تازه کنید.');
            $visible = Entry::visible()->where('kind', 'categories')->pluck('id');
            abort_if($d['default'] !== null && ! $visible->contains((int) $d['default']), 422, 'یک دسته منتشرشده را برای نمایش اولیه انتخاب کنید.');
            $positions = array_flip($ids);
            foreach ($categories as $c) {
                $c->priority = $positions[$c->id] + 1;
                if ($c->isDirty()) {
                    $c->save();
                }
            }
            DB::table('sales_settings')->whereId(1)->update(['home_category_id' => $d['default']]);

            return ['ok' => true];
        });
    }
}
