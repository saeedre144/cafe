<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CampaignController extends Controller
{
    public static function current()
    {
        $now = now('Asia/Tehran')->format('Y-m-d H:i:s');

        return DB::table('campaigns')->where('active', true)->where('starts', '<=', $now)->where('ends', '>', $now)->orderByDesc('percent')->orderBy('id')->get();
    }

    public function save(Request $request, int $id = 0)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'percent' => 'required|integer|min:1|max:100', 'minimum' => 'required|integer|min:0|max:1000000000000', 'starts' => 'required|date_format:Y-m-d H:i', 'ends' => 'required|date_format:Y-m-d H:i|after:starts', 'active' => 'required|boolean']);
        if ($id) {
            DB::table('campaigns')->whereId($id)->update($data);
        } else {
            DB::table('campaigns')->insert($data);
        }

        return ['ok' => true];
    }

    public function delete(int $id)
    {
        DB::table('campaigns')->delete($id);

        return ['ok' => true];
    }
}
