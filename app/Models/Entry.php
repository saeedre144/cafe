<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Entry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['published_at'=>'datetime','grindable' => 'boolean', 'arabica' => 'integer', 'powder' => 'boolean', 'gallery' => 'array', 'active' => 'boolean', 'inquiry' => 'boolean', 'available' => 'boolean', 'intensity' => 'float'];

    public static function paused(bool $lock = false): bool
    {
        $query = DB::table('sales_settings')->where('id', 1);

        return (bool) ($lock ? $query->lockForUpdate() : $query)->value('inquiry');
    }

    public function expired(): bool
    {
        return $this->expires_on && $this->expires_on < now('Asia/Tehran')->toDateString();
    }

    public function canSell(): bool
    {
        return $this->available && ! $this->expired() && $this->stock >= ($this->unit === 'weight' ? 100 : 1);
    }

    public static function slugFor($kind, $s, $id = 0)
    {
        $base = trim(preg_replace('/[^\pL\pN]+/u', '-', mb_strtolower($s)), '-') ?: 'taaq';
        $slug = $base;
        for ($i = 2; self::where(compact('kind', 'slug'))->where('id', '!=', $id)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    public static function visible()
    {
        $items = self::where('active', true)->orderBy('priority')->orderBy('id')->get()->keyBy('id');

        return $items->filter(function ($item) use ($items) {
            while ($item->parent_id) {
                $item = $items->get($item->parent_id);
                if (! $item) {
                    return false;
                }
            }

            return true;
        })->values();
    }
}
